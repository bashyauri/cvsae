<?php

namespace App\Filament\Resources\TradeCapacities\Tables;

use App\Models\CvsaeApplication;
use App\Models\TradeCapacity;
use App\Models\TradeGroup;
use App\Models\TradeWaitlistEntry;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TradeCapacitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('changes.actor'))
            ->columns([
                TextColumn::make('academicSession.name')
                    ->searchable(),
                TextColumn::make('trade.name')
                    ->searchable(),
                TextColumn::make('capacity')
                    ->label('Total trade capacity')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('timetable_availability')
                    ->label('Places left by timetable')
                    ->state(fn (TradeCapacity $record): string => self::timetableAvailability($record))
                    ->wrap(),
                TextColumn::make('changes_count')->counts('changes')->label('Changes'),
                TextColumn::make('change_history')
                    ->label('Capacity change history')
                    ->state(fn ($record): string => $record->changes
                        ->sortByDesc('created_at')
                        ->map(fn ($change): string => sprintf(
                            '%d → %d | %s | %s | %s',
                            $change->old_capacity,
                            $change->new_capacity,
                            $change->actor?->name ?? 'Former staff account',
                            $change->created_at?->format('Y-m-d H:i') ?? 'Date unavailable',
                            $change->reason ?: 'No reason recorded',
                        ))
                        ->implode("\n"))
                    ->placeholder('No changes recorded')
                    ->wrap()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }

    private static function timetableAvailability(TradeCapacity $capacity): string
    {
        $groups = TradeGroup::query()
            ->where('academic_session_id', $capacity->academic_session_id)
            ->where('trade_id', $capacity->trade_id)
            ->get(['id', 'period', 'capacity']);

        if ($groups->isEmpty()) {
            return 'No timetable groups configured';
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

        $remainingByPeriod = $groups
            ->groupBy('period')
            ->map(fn ($periodGroups): int => $periodGroups->sum(fn (TradeGroup $group): int => max(
                0,
                (int) $group->capacity
                    - (int) $allocatedByGroup->get($group->id, 0)
                    - (int) $offeredByGroup->get($group->id, 0),
            )));
        $allocatedTrade = CvsaeApplication::query()
            ->where('academic_session_id', $capacity->academic_session_id)
            ->where('allocated_trade_id', $capacity->trade_id)
            ->whereNotNull('allocated_at')
            ->count();
        $offeredTrade = TradeWaitlistEntry::query()
            ->where('academic_session_id', $capacity->academic_session_id)
            ->where('trade_id', $capacity->trade_id)
            ->where('status', 'offered')
            ->count();
        $tradePlacesLeft = max(0, (int) $capacity->capacity - $allocatedTrade - $offeredTrade);
        $regularPlacesLeft = min($tradePlacesLeft, (int) ($remainingByPeriod->get('evening') ?? 0));
        $eveningPlacesLeft = min($tradePlacesLeft, (int) ($remainingByPeriod->get('morning') ?? 0));
        $groupCapacity = $groups->sum('capacity');

        return "Group seats configured: {$groupCapacity} | Trade places left: {$tradePlacesLeft} | Regular timetable (F–J): {$regularPlacesLeft} left | Evening timetable (A–E): {$eveningPlacesLeft} left";
    }
}
