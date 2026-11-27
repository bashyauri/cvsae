<?php

namespace App\Filament\Resources\CvsaeApplications\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class CvsaeApplicationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('application_reference'),
                TextEntry::make('academicSession.name')
                    ->label('Academic session'),
                TextEntry::make('registration_account_id')
                    ->numeric(),
                TextEntry::make('matric_no'),
                TextEntry::make('application_type'),
                TextEntry::make('surname'),
                TextEntry::make('other_names'),
                TextEntry::make('department')
                    ->placeholder('-'),
                TextEntry::make('level')
                    ->placeholder('-'),
                TextEntry::make('sex')
                    ->placeholder('-'),
                TextEntry::make('date_of_birth')
                    ->placeholder('-'),
                TextEntry::make('phone_number'),
                TextEntry::make('email')
                    ->label('Email address')
                    ->placeholder('-'),
                TextEntry::make('student_programme'),
                TextEntry::make('firstChoiceTrade.name')
                    ->label('First choice trade')
                    ->placeholder('-'),
                TextEntry::make('fallbackTrade.name')
                    ->label('Alternative trade')
                    ->placeholder('-'),
                TextEntry::make('waitlistTrade.name')
                    ->label('Waitlist trade')
                    ->placeholder('-'),
                TextEntry::make('carry_over_trade')
                    ->placeholder('-'),
                TextEntry::make('passport_filename')
                    ->placeholder('-'),
                TextEntry::make('status'),
                TextEntry::make('allocatedTrade.name')
                    ->label('Allocated trade')
                    ->placeholder('-'),
                TextEntry::make('tradeGroup.id')
                    ->label('Trade group')
                    ->placeholder('-'),
                TextEntry::make('coordinator_verified_by')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('coordinator_name')
                    ->placeholder('-'),
                TextEntry::make('coordinator_verified_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('allocated_by')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('student_acknowledged_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('submitted_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('allocated_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('staff_notes')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
                RepeatableEntry::make('allocationChanges')
                    ->label('Allocation history')
                    ->schema([
                        TextEntry::make('change_type')->label('Change'),
                        TextEntry::make('actor.name')->label('Staff member')->placeholder('Automatic'),
                        TextEntry::make('oldTrade.name')->label('Previous trade')->placeholder('-'),
                        TextEntry::make('oldGroup.code')->label('Previous group')->placeholder('-'),
                        TextEntry::make('newTrade.name')->label('New trade')->placeholder('-'),
                        TextEntry::make('newGroup.code')->label('New group')->placeholder('-'),
                        TextEntry::make('reason')->placeholder('-'),
                        TextEntry::make('created_at')->dateTime(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
