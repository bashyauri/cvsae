<?php

namespace App\Filament\Resources\TradeGroups\Pages;

use App\Filament\Resources\TradeGroups\TradeGroupResource;
use App\Models\TradeWaitlistEntry;
use App\Services\Cvsae\TradeAllocationService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditTradeGroup extends EditRecord
{
    protected static string $resource = TradeGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            $group = $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());
            $tradeCapacity = $group->trade->capacities()
                ->where('academic_session_id', $group->academic_session_id)
                ->value('capacity');
            $otherGroupCapacity = $group->trade->groups()
                ->where('academic_session_id', $group->academic_session_id)
                ->where('id', '!=', $group->getKey())
                ->sum('capacity');

            if ($tradeCapacity === null || ((int) $data['capacity'] + (int) $otherGroupCapacity) > (int) $tradeCapacity) {
                throw ValidationException::withMessages([
                    'data.capacity' => 'The total capacity across this trade’s groups cannot exceed the trade capacity.',
                ]);
            }

            $allocated = $group->applications()->whereNotNull('allocated_at')->count();
            $offered = TradeWaitlistEntry::query()->where('offered_group_id', $group->id)->where('status', 'offered')->count();
            if ((int) $data['capacity'] < ($allocated + $offered)) {
                throw ValidationException::withMessages([
                    'data.capacity' => 'Group capacity cannot be lower than allocated students plus active seat offers.',
                ]);
            }

            $group->update($data);

            return $group;
        });
    }

    protected function afterSave(): void
    {
        $group = $this->getRecord();
        app(TradeAllocationService::class)->offerAvailablePlaces((int) $group->academic_session_id, (int) $group->trade_id);
    }
}
