<?php

namespace App\Filament\Resources\ApplicationCorrectionRequests\Schemas;

use App\Models\CvsaeApplication;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ApplicationCorrectionRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 2])
            ->components([
                TextEntry::make('application.application_reference')
                    ->label('Application reference'),
                TextEntry::make('application.matric_no')
                    ->label('Matric number'),
                TextEntry::make('application.surname')
                    ->label('Surname'),
                TextEntry::make('application.other_names')
                    ->label('Other names'),
                TextEntry::make('application.student_programme')
                    ->label('Student-selected programme')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'regular' => 'Regular',
                        'evening' => 'Evening',
                        default => $state ?? '-',
                    }),
                TextEntry::make('application.student_programme')
                    ->label('CVSAE timetable period')
                    ->formatStateUsing(fn (?string $state): string => $state === 'evening'
                        ? 'Morning, 10:00 am-12:00 pm (Groups A-E)'
                        : 'Evening, 4:00-6:00 pm (Groups F-J)'),
                TextEntry::make('application.application_type')
                    ->label('Application type')
                    ->formatStateUsing(fn (?string $state): string => CvsaeApplication::APPLICATION_TYPES[$state ?? ''] ?? $state ?? '-'),
                TextEntry::make('application.carry_over_trade')
                    ->label('Carry-over trade')
                    ->placeholder('None'),
                TextEntry::make('application.allocatedTrade.name')
                    ->label('Current allocated trade')
                    ->placeholder('Not allocated'),
                TextEntry::make('application.tradeGroup.code')
                    ->label('Current group')
                    ->placeholder('Not allocated'),
                TextEntry::make('application.tradeGroup.day_of_week')
                    ->label('Current class day')
                    ->placeholder('Not allocated'),
                TextEntry::make('requested_correction')
                    ->columnSpanFull(),
                TextEntry::make('status'),
                TextEntry::make('reviewed_by')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('reviewer_notes')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('submitted_at')
                    ->dateTime(),
                TextEntry::make('reviewed_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
