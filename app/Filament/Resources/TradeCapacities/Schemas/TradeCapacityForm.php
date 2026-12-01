<?php

namespace App\Filament\Resources\TradeCapacities\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TradeCapacityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('academic_session_id')
                    ->relationship('academicSession', 'name')
                    ->disabled(fn ($record): bool => $record !== null)
                    ->dehydrated()
                    ->required(),
                Select::make('trade_id')
                    ->relationship('trade', 'name')
                    ->disabled(fn ($record): bool => $record !== null)
                    ->dehydrated()
                    ->required(),
                TextInput::make('capacity')
                    ->required()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(65535)
                    ->helperText('This is the total seat limit for the trade. Student availability is also limited by timetable group capacity. Check “Places left by timetable” in the Trade Capacities list and adjust groups under Trade Groups. Any change is recorded in the audit history.'),
                Textarea::make('reason')
                    ->label('Change reason')
                    ->maxLength(500)
                    ->columnSpanFull(),
            ]);
    }
}
