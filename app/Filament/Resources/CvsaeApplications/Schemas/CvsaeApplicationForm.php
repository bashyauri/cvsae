<?php

namespace App\Filament\Resources\CvsaeApplications\Schemas;

use App\Models\CvsaeApplication;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CvsaeApplicationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('application_reference')
                    ->required(),
                Select::make('academic_session_id')
                    ->relationship('academicSession', 'name')
                    ->required(),
                TextInput::make('registration_account_id')
                    ->required()
                    ->numeric(),
                TextInput::make('matric_no')
                    ->required(),
                Select::make('application_type')
                    ->options(CvsaeApplication::APPLICATION_TYPES)
                    ->required(),
                TextInput::make('surname')
                    ->required(),
                TextInput::make('other_names')
                    ->required(),
                TextInput::make('department'),
                TextInput::make('level'),
                TextInput::make('sex'),
                TextInput::make('date_of_birth'),
                TextInput::make('phone_number')
                    ->tel()
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email(),
                TextInput::make('student_programme')
                    ->required(),
                Select::make('first_choice_trade_id')
                    ->relationship('firstChoiceTrade', 'name'),
                TextInput::make('fallback_trade_id')
                    ->numeric(),
                Select::make('waitlist_trade_id')
                    ->relationship('waitlistTrade', 'name'),
                TextInput::make('carry_over_trade'),
                TextInput::make('passport_filename'),
                TextInput::make('status')
                    ->required()
                    ->default('draft'),
                Select::make('allocated_trade_id')
                    ->relationship('allocatedTrade', 'name'),
                Select::make('trade_group_id')
                    ->relationship('tradeGroup', 'id'),
                TextInput::make('coordinator_verified_by')
                    ->numeric(),
                TextInput::make('coordinator_name'),
                DateTimePicker::make('coordinator_verified_at'),
                TextInput::make('allocated_by')
                    ->numeric(),
                DateTimePicker::make('student_acknowledged_at'),
                DateTimePicker::make('submitted_at'),
                DateTimePicker::make('allocated_at'),
                Textarea::make('staff_notes')
                    ->columnSpanFull(),
            ]);
    }
}
