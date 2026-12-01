<?php

namespace App\Filament\Resources\TradeCapacities\Schemas;

use App\Models\TradeCapacity;
use App\Services\Cvsae\TradeGroupCapacityDistributor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

class TradeCapacityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('academic_session_id')
                    ->relationship('academicSession', 'name')
                    ->live()
                    ->disabled(fn ($record): bool => $record !== null)
                    ->dehydrated()
                    ->required(),
                Select::make('trade_id')
                    ->relationship('trade', 'name')
                    ->live()
                    ->disabled(fn ($record): bool => $record !== null)
                    ->dehydrated()
                    ->required(),
                TextInput::make('capacity')
                    ->required()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(65535)
                    ->live(onBlur: true)
                    ->helperText(function (Get $get, ?TradeCapacity $record): string {
                        $sessionId = $get('academic_session_id') ?: $record?->academic_session_id;
                        $tradeId = $get('trade_id') ?: $record?->trade_id;
                        $totalCapacity = $get('capacity');

                        if (! $sessionId || ! $tradeId || ! is_numeric($totalCapacity) || (int) $totalCapacity < 1) {
                            return 'Enter a trade capacity and select its academic session and trade to preview the group split.';
                        }

                        if ($record !== null && (int) $totalCapacity === (int) $record->capacity) {
                            return 'The total is unchanged, so saving will keep the current group capacities. Use “Redistribute groups evenly” if you want to spread this total again.';
                        }

                        try {
                            $distribution = app(TradeGroupCapacityDistributor::class)->preview(
                                (int) $sessionId,
                                (int) $tradeId,
                                (int) $totalCapacity,
                            );
                        } catch (ValidationException $exception) {
                            return collect($exception->errors())->flatten()->first()
                                ?? 'The group distribution preview is not available.';
                        }

                        $groupSplit = collect($distribution)
                            ->map(fn (int $seats, string $code): string => "{$code}: {$seats}")
                            ->implode(', ');
                        $regularPlaces = collect($distribution)->only(['F', 'G', 'H', 'I', 'J'])->sum();
                        $eveningPlaces = collect($distribution)->only(['A', 'B', 'C', 'D', 'E'])->sum();

                        return "Preview after saving — {$groupSplit}. Regular timetable (F–J): {$regularPlaces} seats; Evening timetable (A–E): {$eveningPlaces} seats. Existing allocations and seat offers are preserved.";
                    }),
                Textarea::make('reason')
                    ->label('Change reason')
                    ->maxLength(500)
                    ->columnSpanFull(),
            ]);
    }
}
