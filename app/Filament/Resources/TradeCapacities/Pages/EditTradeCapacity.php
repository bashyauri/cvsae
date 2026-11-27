<?php

namespace App\Filament\Resources\TradeCapacities\Pages;

use App\Filament\Resources\TradeCapacities\TradeCapacityResource;
use App\Models\TradeWaitlistEntry;
use App\Services\Cvsae\TradeAllocationService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditTradeCapacity extends EditRecord
{
    protected static string $resource = TradeCapacityResource::class;

    protected function getHeaderActions(): array
    {
        return [
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $reason = trim((string) ($data['reason'] ?? ''));
        unset($data['reason']);

        return DB::transaction(function () use ($record, $data, $reason): Model {
            $capacity = $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());
            $oldCapacity = (int) $capacity->capacity;
            $newCapacity = (int) $data['capacity'];

            $groupCapacity = $capacity->trade->groups()
                ->where('academic_session_id', $capacity->academic_session_id)
                ->sum('capacity');

            if ($newCapacity < $groupCapacity) {
                throw ValidationException::withMessages([
                    'data.capacity' => "Trade capacity cannot be lower than the {$groupCapacity} seats configured across its timetable groups.",
                ]);
            }

            if ($newCapacity < $oldCapacity) {
                $allocatedCount = $capacity->trade->applications()
                    ->where('academic_session_id', $capacity->academic_session_id)
                    ->whereNotNull('allocated_trade_id')
                    ->count();

                $offeredCount = TradeWaitlistEntry::query()
                    ->where('academic_session_id', $capacity->academic_session_id)
                    ->where('trade_id', $capacity->trade_id)
                    ->where('status', 'offered')
                    ->count();

                if ($newCapacity < ($allocatedCount + $offeredCount)) {
                    throw ValidationException::withMessages([
                        'data.capacity' => 'Capacity cannot be lower than the allocated students plus active reserved seat offers.',
                    ]);
                }
            }

            $capacity->fill($data);
            $capacity->updated_by = auth()->id();
            $capacity->save();

            if ($newCapacity !== $oldCapacity) {
                $capacity->changes()->create([
                    'changed_by' => auth()->id(),
                    'old_capacity' => $oldCapacity,
                    'new_capacity' => $newCapacity,
                    'reason' => $reason !== '' ? $reason : null,
                ]);
            }

            return $capacity;
        });
    }

    protected function afterSave(): void
    {
        $capacity = $this->getRecord();
        app(TradeAllocationService::class)->offerAvailablePlaces((int) $capacity->academic_session_id, (int) $capacity->trade_id);
    }
}
