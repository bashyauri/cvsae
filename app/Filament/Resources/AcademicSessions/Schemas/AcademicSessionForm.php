<?php

namespace App\Filament\Resources\AcademicSessions\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AcademicSessionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                Toggle::make('is_active')
                    ->required(),
                DateTimePicker::make('application_opens_at'),
                DateTimePicker::make('application_closes_at'),
            ]);
    }
}
