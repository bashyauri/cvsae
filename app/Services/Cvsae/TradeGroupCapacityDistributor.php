<?php

namespace App\Services\Cvsae;

use App\Models\CvsaeApplication;
use App\Models\TradeGroup;
use App\Models\TradeWaitlistEntry;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class TradeGroupCapacityDistributor
{
    public function distribute(int $academicSessionId, int $tradeId, int $totalCapacity): void
    {
        $groups = TradeGroup::query()
            ->where('academic_session_id', $academicSessionId)
            ->where('trade_id', $tradeId)
            ->orderBy('code')
            ->lockForUpdate()
            ->get();

        $capacities = $this->calculateDistribution($groups, $totalCapacity);

        foreach ($groups as $group) {
            $group->update(['capacity' => $capacities[$group->id]]);
        }
    }

    /** @return array<string, int> */
    public function preview(int $academicSessionId, int $tradeId, int $totalCapacity): array
    {
        $groups = TradeGroup::query()
            ->where('academic_session_id', $academicSessionId)
            ->where('trade_id', $tradeId)
            ->orderBy('code')
            ->get();
        $capacities = $this->calculateDistribution($groups, $totalCapacity);

        return $groups->mapWithKeys(fn (TradeGroup $group): array => [
            $group->code => $capacities[$group->id],
        ])->all();
    }

    /** @return array<int, int> */
    private function calculateDistribution(Collection $groups, int $totalCapacity): array
    {
        if ($groups->pluck('code')->all() !== range('A', 'J')) {
            throw ValidationException::withMessages([
                'data.capacity' => 'Create all ten timetable groups (A–J) for this trade before setting its capacity.',
            ]);
        }

        $groupIds = $groups->modelKeys();
        $allocatedByGroup = CvsaeApplication::query()
            ->whereIn('trade_group_id', $groupIds)
            ->whereNotNull('allocated_at')
            ->selectRaw('trade_group_id, COUNT(*) AS total')
            ->groupBy('trade_group_id')
            ->pluck('total', 'trade_group_id');
        $offeredByGroup = TradeWaitlistEntry::query()
            ->whereIn('offered_group_id', $groupIds)
            ->where('status', 'offered')
            ->selectRaw('offered_group_id, COUNT(*) AS total')
            ->groupBy('offered_group_id')
            ->pluck('total', 'offered_group_id');

        $capacities = $groups->mapWithKeys(fn (TradeGroup $group): array => [
            $group->id => (int) $allocatedByGroup->get($group->id, 0) + (int) $offeredByGroup->get($group->id, 0),
        ]);
        $occupiedSeats = $capacities->sum();

        if ($occupiedSeats > $totalCapacity) {
            throw ValidationException::withMessages([
                'data.capacity' => 'Trade capacity cannot be lower than the students already allocated or holding group offers.',
            ]);
        }

        for ($seat = $occupiedSeats; $seat < $totalCapacity; $seat++) {
            $leastFullGroupId = $capacities->sort()->keys()->first();
            $capacities->put($leastFullGroupId, $capacities->get($leastFullGroupId) + 1);
        }

        return $capacities->all();
    }
}
