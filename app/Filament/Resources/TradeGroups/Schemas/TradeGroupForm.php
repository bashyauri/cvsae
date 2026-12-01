<?php

namespace App\Filament\Resources\TradeGroups\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TradeGroupForm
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
                TextInput::make('code')
                    ->disabled()
                    ->dehydrated()
                    ->required(),
                TextInput::make('day_of_week')
                    ->disabled()
                    ->dehydrated()
                    ->required(),
                TextInput::make('period')
                    ->disabled()
                    ->dehydrated()
                    ->required(),
                TextInput::make('capacity')
                    ->required()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(65535)
                    ->default(20)
                    ->helperText('Seats in this group only. Groups A–E are morning groups for Evening students; F–J are evening groups for Regular students. The places shown to applicants depend on the total capacity of their five eligible groups and remaining trade capacity.'),
            ]);
    }
}
