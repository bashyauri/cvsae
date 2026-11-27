<?php

namespace App\Filament\Resources\ApplicationCorrectionRequests\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class ApplicationCorrectionRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('requested_correction')
                    ->required()
                    ->disabled()
                    ->columnSpanFull(),
                Select::make('status')
                    ->options(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'])
                    ->required()
                    ->disabled(fn ($record): bool => $record !== null && $record->status !== 'pending')
                    ->dehydrated(),
                Textarea::make('reviewer_notes')
                    ->maxLength(2000)
                    ->columnSpanFull(),
            ]);
    }
}
