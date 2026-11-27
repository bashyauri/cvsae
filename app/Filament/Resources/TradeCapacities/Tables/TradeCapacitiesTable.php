<?php

namespace App\Filament\Resources\TradeCapacities\Tables;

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
                    ->numeric()
                    ->sortable(),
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
}
