<?php

namespace App\Services\Cvsae;

use App\Models\AcademicSession;
use App\Models\ApplicationAllocationChange;
use App\Models\CvsaeApplication;
use App\Models\Student;
use App\Models\TradeCapacity;
use App\Models\TradeGroup;
use App\Models\TradeWaitlistEntry;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TradeAllocationService
{
    /** @param array<string, mixed> $data */
    public function submit(CvsaeApplication $application, Student $student, array $data): CvsaeApplication
    {
        return DB::transaction(function () use ($application, $data): CvsaeApplication {
            $record = CvsaeApplication::query()->lockForUpdate()->findOrFail($application->getKey());

            if ($record->allocated_at !== null) {
                throw ValidationException::withMessages(['application' => 'This application has been allocated. Submit a correction request if something needs to change.']);
            }

            $session = AcademicSession::query()->lockForUpdate()->findOrFail($record->academic_session_id);
            $now = now();

            if (($session->application_opens_at !== null && $now->lt($session->application_opens_at))
                || ($session->application_closes_at !== null && $now->gt($session->application_closes_at))) {
                throw ValidationException::withMessages(['application' => 'The application window is closed.']);
            }

            $oldWaitlistEntry = TradeWaitlistEntry::query()
                ->where('cvsae_application_id', $record->getKey())
                ->whereIn('status', ['waiting', 'offered'])
                ->lockForUpdate()
                ->first();

            if ($oldWaitlistEntry?->status === 'offered') {
                throw ValidationException::withMessages(['application' => 'Please accept or decline your open seat offer before editing this application.']);
            }

            $waitlistTradeId = $data['waitlist_trade_id'] ?? null;
            $record->fill($data);
            $record->status = 'submitted';
            $record->submitted_at ??= $now;
            $record->student_acknowledged_at = $now;
            $record->waitlist_trade_id = null;
            $record->save();

            if ($oldWaitlistEntry !== null) {
                $oldWaitlistEntry->update(['status' => 'cancelled', 'responded_at' => $now, 'offered_group_id' => null]);
            }

            $tradeIds = collect([
                $record->first_choice_trade_id,
                $record->fallback_trade_id,
                $waitlistTradeId,
            ])->filter()->unique()->sort()->values();

            $capacities = TradeCapacity::query()
                ->where('academic_session_id', $record->academic_session_id)
                ->whereIn('trade_id', $tradeIds)
                ->orderBy('trade_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('trade_id');

            $allocationTradeIds = collect([
                $record->first_choice_trade_id,
                $record->fallback_trade_id,
            ])->filter()->unique()->sort()->values();

            foreach ($allocationTradeIds as $tradeId) {
                $capacity = $capacities->get($tradeId);
                if ($capacity === null || $this->allocatedAndOfferedCount($record->academic_session_id, (int) $tradeId) >= (int) $capacity->capacity) {
                    continue;
                }

                $group = $this->availableGroup($record, (int) $tradeId);
                if ($group === null) {
                    continue;
                }

                $this->allocate($record, (int) $tradeId, $group, $now, null, 'automatic');

                return $record->refresh();
            }

            if ($waitlistTradeId === null) {
                throw ValidationException::withMessages([
                    'first_choice_trade_id' => 'Your selected trade has no place for your timetable. Select another available trade or choose a trade to join its waitlist.',
                ]);
            }

            $capacity = $capacities->get($waitlistTradeId);
            if ($capacity === null) {
                $capacity = TradeCapacity::query()
                    ->where('academic_session_id', $record->academic_session_id)
                    ->where('trade_id', $waitlistTradeId)
                    ->lockForUpdate()
                    ->first();
            }

            $eligibleGroupIsAvailable = $capacity !== null
                && $this->allocatedAndOfferedCount($record->academic_session_id, (int) $waitlistTradeId) < (int) $capacity->capacity
                && $this->availableGroup($record, (int) $waitlistTradeId) !== null;

            if ($eligibleGroupIsAvailable) {
                throw ValidationException::withMessages([
                    'waitlist_trade_id' => 'That trade currently has a place for your timetable. Select it as your trade or alternative instead of joining its waitlist.',
                ]);
            }

            if ($capacity === null) {
                throw ValidationException::withMessages(['waitlist_trade_id' => 'This trade is not configured for the active session. Choose another trade.']);
            }

            TradeWaitlistEntry::query()->updateOrCreate(
                ['cvsae_application_id' => $record->getKey(), 'trade_id' => $waitlistTradeId],
                [
                    'academic_session_id' => $record->academic_session_id,
                    'status' => 'waiting',
                    'waitlisted_at' => $now,
                    'offered_at' => null,
                    'offered_group_id' => null,
                    'responded_at' => null,
                ],
            );

            $record->update(['status' => 'waitlisted', 'waitlist_trade_id' => $waitlistTradeId]);

            return $record->refresh();
        }, 3);
    }

    public function availablePlaces(int $academicSessionId, int $tradeId): int
    {
        $capacity = TradeCapacity::query()
            ->where('academic_session_id', $academicSessionId)
            ->where('trade_id', $tradeId)
            ->value('capacity');

        if ($capacity === null) {
            return 0;
        }

        return max(0, (int) $capacity - $this->allocatedAndOfferedCount($academicSessionId, $tradeId));
    }

    public function availablePlacesForProgramme(int $academicSessionId, int $tradeId, string $programme): int
    {
        $period = $programme === 'regular' ? 'evening' : 'morning';
        $eligibleGroupPlaces = TradeGroup::query()
            ->where('academic_session_id', $academicSessionId)
            ->where('trade_id', $tradeId)
            ->where('period', $period)
            ->get()
            ->sum(function (TradeGroup $group): int {
                $allocated = CvsaeApplication::query()->where('trade_group_id', $group->id)->whereNotNull('allocated_at')->count();
                $offered = TradeWaitlistEntry::query()->where('offered_group_id', $group->id)->where('status', 'offered')->count();

                return max(0, (int) $group->capacity - $allocated - $offered);
            });

        return min($this->availablePlaces($academicSessionId, $tradeId), (int) $eligibleGroupPlaces);
    }

    public function offerNextAvailablePlace(int $academicSessionId, int $tradeId): bool
    {
        return DB::transaction(function () use ($academicSessionId, $tradeId): bool {
            $capacity = TradeCapacity::query()
                ->where('academic_session_id', $academicSessionId)
                ->where('trade_id', $tradeId)
                ->lockForUpdate()
                ->first();

            if ($capacity === null || $this->allocatedAndOfferedCount($academicSessionId, $tradeId) >= (int) $capacity->capacity) {
                return false;
            }

            $entries = TradeWaitlistEntry::query()
                ->with('application')
                ->where('academic_session_id', $academicSessionId)
                ->where('trade_id', $tradeId)
                ->where('status', 'waiting')
                ->orderBy('waitlisted_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($entries as $entry) {
                $group = $this->availableGroup($entry->application, $tradeId);
                if ($group === null) {
                    continue;
                }

                $now = now();
                $entry->update(['status' => 'offered', 'offered_group_id' => $group->id, 'offered_at' => $now]);
                $entry->application->update(['status' => 'seat_offered']);

                return true;
            }

            return false;
        }, 3);
    }

    public function offerAvailablePlaces(int $academicSessionId, int $tradeId): int
    {
        $offers = 0;
        while ($this->offerNextAvailablePlace($academicSessionId, $tradeId)) {
            $offers++;
        }

        return $offers;
    }

    public function acceptOffer(TradeWaitlistEntry $entry, Student $student): CvsaeApplication
    {
        return DB::transaction(function () use ($entry, $student): CvsaeApplication {
            $lockedEntry = TradeWaitlistEntry::query()->lockForUpdate()->findOrFail($entry->getKey());
            $application = CvsaeApplication::query()->lockForUpdate()->findOrFail($lockedEntry->cvsae_application_id);

            if ((int) $application->registration_account_id !== (int) $student->registration_account_id
                || $application->allocated_at !== null
                || $application->status !== 'seat_offered'
                || (int) $application->academic_session_id !== (int) $lockedEntry->academic_session_id
                || (int) $application->waitlist_trade_id !== (int) $lockedEntry->trade_id
                || $lockedEntry->status !== 'offered'
                || $lockedEntry->offered_group_id === null) {
                throw ValidationException::withMessages(['offer' => 'This seat offer is no longer available.']);
            }

            TradeCapacity::query()
                ->where('academic_session_id', $lockedEntry->academic_session_id)
                ->where('trade_id', $lockedEntry->trade_id)
                ->lockForUpdate()
                ->firstOrFail();
            $group = TradeGroup::query()->lockForUpdate()->findOrFail($lockedEntry->offered_group_id);
            $now = now();
            $this->allocate($application, (int) $lockedEntry->trade_id, $group, $now, null, 'waitlist_offer_accepted', 'Student accepted a seat offer.');
            $lockedEntry->update(['status' => 'accepted', 'responded_at' => $now]);

            return $application->refresh();
        }, 3);
    }

    public function manuallyAllocate(CvsaeApplication $application, int $tradeId, int $groupId, User $actor, string $reason): CvsaeApplication
    {
        $result = DB::transaction(function () use ($application, $tradeId, $groupId, $actor, $reason): array {
            $record = CvsaeApplication::query()->lockForUpdate()->findOrFail($application->getKey());
            $sessionId = (int) $record->academic_session_id;
            $previousTradeId = $record->allocated_trade_id === null ? null : (int) $record->allocated_trade_id;
            $previousGroupId = $record->trade_group_id === null ? null : (int) $record->trade_group_id;

            if (TradeWaitlistEntry::query()
                ->where('cvsae_application_id', $record->getKey())
                ->where('status', 'offered')
                ->exists()) {
                throw ValidationException::withMessages([
                    'allocation' => 'This student has an open waitlist offer. Have them accept or decline it before changing the allocation.',
                ]);
            }

            $capacity = TradeCapacity::query()
                ->where('academic_session_id', $sessionId)
                ->where('trade_id', $tradeId)
                ->lockForUpdate()
                ->first();
            $group = TradeGroup::query()
                ->whereKey($groupId)
                ->where('academic_session_id', $sessionId)
                ->where('trade_id', $tradeId)
                ->lockForUpdate()
                ->first();

            if ($capacity === null || $group === null) {
                throw ValidationException::withMessages(['allocation' => 'Choose a trade and group configured for this application session.']);
            }

            $eligiblePeriod = $record->student_programme === 'regular' ? 'evening' : 'morning';
            if ($group->period !== $eligiblePeriod) {
                throw ValidationException::withMessages(['group_id' => 'The selected group does not match the student’s Regular/Evening timetable.']);
            }

            if ($this->allocatedAndOfferedCount($sessionId, $tradeId, (int) $record->id) >= (int) $capacity->capacity) {
                throw ValidationException::withMessages(['trade_id' => 'The selected trade has no remaining places.']);
            }

            $allocatedInGroup = CvsaeApplication::query()
                ->where('trade_group_id', $group->id)
                ->whereNotNull('allocated_at')
                ->where('id', '!=', $record->id)
                ->count();
            $offeredInGroup = TradeWaitlistEntry::query()
                ->where('offered_group_id', $group->id)
                ->where('status', 'offered')
                ->count();

            if (($allocatedInGroup + $offeredInGroup) >= (int) $group->capacity) {
                throw ValidationException::withMessages(['group_id' => 'The selected group is full.']);
            }

            $this->allocate($record, $tradeId, $group, now(), (int) $actor->id, 'manual', trim($reason));

            return [
                'application' => $record->refresh(),
                'session_id' => $sessionId,
                'old_trade_id' => $previousTradeId,
                'old_group_id' => $previousGroupId,
                'new_trade_id' => $tradeId,
                'new_group_id' => $groupId,
            ];
        }, 3);

        if ($result['old_trade_id'] !== null
            && ($result['old_trade_id'] !== $result['new_trade_id'] || $result['old_group_id'] !== $result['new_group_id'])) {
            $this->offerAvailablePlaces($result['session_id'], $result['old_trade_id']);
        }

        return $result['application'];
    }

    public function releaseAllocation(CvsaeApplication $application, User $actor, string $reason): void
    {
        $vacancy = DB::transaction(function () use ($application, $actor, $reason): ?array {
            $record = CvsaeApplication::query()->lockForUpdate()->findOrFail($application->getKey());
            if ($record->allocated_at === null || $record->allocated_trade_id === null || $record->trade_group_id === null) {
                return null;
            }

            $oldTradeId = (int) $record->allocated_trade_id;
            $oldGroupId = (int) $record->trade_group_id;
            ApplicationAllocationChange::query()->create([
                'cvsae_application_id' => $record->id,
                'changed_by' => $actor->id,
                'old_trade_id' => $oldTradeId,
                'old_trade_group_id' => $oldGroupId,
                'change_type' => 'released',
                'reason' => trim($reason),
            ]);

            $record->update([
                'allocated_trade_id' => null,
                'trade_group_id' => null,
                'allocated_by' => $actor->id,
                'allocated_at' => null,
                'status' => 'withdrawn',
            ]);

            return ['session_id' => (int) $record->academic_session_id, 'trade_id' => $oldTradeId];
        }, 3);

        if ($vacancy !== null) {
            $this->offerAvailablePlaces($vacancy['session_id'], $vacancy['trade_id']);
        }
    }

    public function declineOffer(TradeWaitlistEntry $entry, Student $student): void
    {
        $vacancy = DB::transaction(function () use ($entry, $student): ?array {
            $lockedEntry = TradeWaitlistEntry::query()->lockForUpdate()->findOrFail($entry->getKey());
            $application = CvsaeApplication::query()->lockForUpdate()->findOrFail($lockedEntry->cvsae_application_id);

            if ((int) $application->registration_account_id !== (int) $student->registration_account_id || $lockedEntry->status !== 'offered') {
                throw ValidationException::withMessages(['offer' => 'This seat offer is no longer available.']);
            }

            $lockedEntry->update(['status' => 'declined', 'offered_group_id' => null, 'responded_at' => now()]);
            $application->update(['status' => 'waitlist_declined', 'waitlist_trade_id' => null]);

            return ['session' => (int) $lockedEntry->academic_session_id, 'trade' => (int) $lockedEntry->trade_id];
        }, 3);

        $this->offerNextAvailablePlace($vacancy['session'], $vacancy['trade']);
    }

    /** @return array<int, array{trade_id: int, capacity: int, occupied: int, remaining: int, trade: string}> */
    public function availabilityForSession(int $academicSessionId): array
    {
        return TradeCapacity::query()
            ->with('trade')
            ->where('academic_session_id', $academicSessionId)
            ->get()
            ->map(fn (TradeCapacity $capacity): array => [
                'trade_id' => (int) $capacity->trade_id,
                'capacity' => (int) $capacity->capacity,
                'occupied' => $this->allocatedAndOfferedCount($academicSessionId, (int) $capacity->trade_id),
                'remaining' => $this->availablePlaces($academicSessionId, (int) $capacity->trade_id),
                'trade' => $capacity->trade->name,
            ])
            ->all();
    }

    private function allocatedAndOfferedCount(int $academicSessionId, int $tradeId, ?int $excludedApplicationId = null): int
    {
        $allocated = CvsaeApplication::query()
            ->where('academic_session_id', $academicSessionId)
            ->where('allocated_trade_id', $tradeId)
            ->whereNotNull('allocated_at')
            ->when($excludedApplicationId !== null, fn ($query) => $query->where('id', '!=', $excludedApplicationId))
            ->count();
        $offered = TradeWaitlistEntry::query()
            ->where('academic_session_id', $academicSessionId)
            ->where('trade_id', $tradeId)
            ->where('status', 'offered')
            ->count();

        return $allocated + $offered;
    }

    private function availableGroup(CvsaeApplication $application, int $tradeId): ?TradeGroup
    {
        $period = $application->student_programme === 'regular' ? 'evening' : 'morning';
        $groups = TradeGroup::query()
            ->where('academic_session_id', $application->academic_session_id)
            ->where('trade_id', $tradeId)
            ->where('period', $period)
            ->orderBy('code')
            ->lockForUpdate()
            ->get();

        return $groups
            ->map(function (TradeGroup $group): TradeGroup {
                $allocated = CvsaeApplication::query()
                    ->where('trade_group_id', $group->id)
                    ->whereNotNull('allocated_at')
                    ->count();
                $offered = TradeWaitlistEntry::query()
                    ->where('offered_group_id', $group->id)
                    ->where('status', 'offered')
                    ->count();
                $group->setAttribute('remaining_places', max(0, (int) $group->capacity - $allocated - $offered));

                return $group;
            })
            ->filter(fn (TradeGroup $group): bool => $group->remaining_places > 0)
            ->sort(fn (TradeGroup $left, TradeGroup $right): int => $right->remaining_places <=> $left->remaining_places)
            ->first();
    }

    private function allocate(
        CvsaeApplication $application,
        int $tradeId,
        TradeGroup $group,
        Carbon $at,
        ?int $actorId,
        string $changeType,
        ?string $reason = null,
    ): void {
        ApplicationAllocationChange::query()->create([
            'cvsae_application_id' => $application->id,
            'changed_by' => $actorId,
            'old_trade_id' => $application->allocated_trade_id,
            'old_trade_group_id' => $application->trade_group_id,
            'new_trade_id' => $tradeId,
            'new_trade_group_id' => $group->id,
            'change_type' => $changeType,
            'reason' => $reason,
        ]);

        $application->update([
            'allocated_trade_id' => $tradeId,
            'trade_group_id' => $group->id,
            'allocated_by' => $actorId,
            'allocated_at' => $at,
            'status' => 'allocated',
            'waitlist_trade_id' => null,
        ]);
    }
}
