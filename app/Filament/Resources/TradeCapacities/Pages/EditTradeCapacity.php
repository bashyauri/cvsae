<?php

namespace App\Filament\Resources\TradeCapacities\Pages;

use App\Filament\Resources\TradeCapacities\TradeCapacityResource;
use App\Models\TradeWaitlistEntry;
use App\Services\Cvsae\TradeAllocationService;
use App\Services\Cvsae\TradeGroupCapacityDistributor;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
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
            Action::make('redistributeGroups')
                ->label('Redistribute groups evenly')
                ->color('gray')
                ->authorize(fn (): bool => auth()->user()?->can('Update:TradeCapacity') ?? false)
                ->requiresConfirmation()
                ->modalDescription('This will spread the current trade capacity across Groups A–J as evenly as possible. Existing allocations and active seat offers will be preserved; manual group size adjustments may change.')
                ->action(function (): void {
                    $capacity = $this->getRecord();

                    DB::transaction(function () use ($capacity): void {
                        app(TradeGroupCapacityDistributor::class)->distribute(
                            (int) $capacity->academic_session_id,
                            (int) $capacity->trade_id,
                            (int) $capacity->capacity,
                        );
                    });

                    Notification::make()
                        ->success()
                        ->title('Group capacities redistributed')
                        ->body('The seat totals were balanced across Groups A–J while preserving occupied and offered seats.')
                        ->send();
                }),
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
                app(TradeGroupCapacityDistributor::class)->distribute(
                    (int) $capacity->academic_session_id,
                    (int) $capacity->trade_id,
                    $newCapacity,
                );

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
