<?php

namespace App\Filament\Exports;

use App\Models\CvsaeApplication;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Str;

class CvsaeApplicationExporter extends Exporter
{
    protected static ?string $model = CvsaeApplication::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('application_reference')->label('Reference'),
            ExportColumn::make('academicSession.name')->label('Academic session'),
            ExportColumn::make('application_type')
                ->label('Application type')
                ->formatStateUsing(fn (string $state): string => CvsaeApplication::APPLICATION_TYPES[$state] ?? $state),
            ExportColumn::make('matric_no')->label('Matric number'),
            ExportColumn::make('surname')->label('Surname'),
            ExportColumn::make('other_names')->label('Other names'),
            ExportColumn::make('department'),
            ExportColumn::make('level'),
            ExportColumn::make('sex'),
            ExportColumn::make('date_of_birth')->label('Date of birth'),
            ExportColumn::make('phone_number')->label('Phone number'),
            ExportColumn::make('email'),
            ExportColumn::make('student_programme')->label('Programme'),
            ExportColumn::make('firstChoiceTrade.name')->label('Selected trade'),
            ExportColumn::make('secondChoiceTrade.name')->label('Second choice trade'),
            ExportColumn::make('fallbackTrade.name')->label('Alternative trade'),
            ExportColumn::make('waitlistTrade.name')->label('Waitlist trade'),
            ExportColumn::make('carry_over_trade')->label('Carry-over trade'),
            ExportColumn::make('allocatedTrade.name')->label('Allocated trade'),
            ExportColumn::make('tradeGroup.code')->label('Group'),
            ExportColumn::make('tradeGroup.day_of_week')->label('Group day'),
            ExportColumn::make('tradeGroup.period')->label('CVSAE session'),
            ExportColumn::make('status'),
            ExportColumn::make('coordinator_name')->label('Coordinator'),
            ExportColumn::make('coordinator_verified_at')->label('Coordinator verified at'),
            ExportColumn::make('staff_notes')->label('Staff notes'),
            ExportColumn::make('submitted_at')->label('Submitted at'),
            ExportColumn::make('allocated_at')->label('Allocated at'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your CVSAE application export has completed and '.Str::of('row')->counted($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.Str::of('row')->counted($failedRowsCount).' failed to export.';
        }

        return $body;
    }
}
