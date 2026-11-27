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
                    ->helperText('Initial capacity is 200. Any change is recorded in the audit history.'),
                Textarea::make('reason')
                    ->label('Change reason')
                    ->maxLength(500)
                    ->columnSpanFull(),
            ]);
    }
}
