<?php

namespace App\Filament\Resources\CvsaeApplications\Tables;

use App\Models\CvsaeApplication;
use App\Models\TradeGroup;
use App\Services\RegistrationPortal\RegistrationPortalService;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

class CvsaeApplicationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('application_reference')->searchable(),
                TextColumn::make('matric_no')->searchable()->copyable(),
                TextColumn::make('surname')->searchable(),
                TextColumn::make('other_names')->searchable(),
                TextColumn::make('department')->searchable()->sortable(),
                TextColumn::make('level')->sortable()->toggleable(),
                TextColumn::make('sex')->sortable()->toggleable(),
                TextColumn::make('academicSession.name')->label('Session')->sortable(),
                TextColumn::make('application_type')->badge()->formatStateUsing(fn (string $state): string => CvsaeApplication::APPLICATION_TYPES[$state] ?? $state),
                TextColumn::make('student_programme')->badge()->formatStateUsing(fn (string $state): string => ucfirst($state)),
                TextColumn::make('firstChoiceTrade.name')->label('Selected trade'),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'allocated' => 'success',
                    'waitlisted', 'seat_offered' => 'warning',
                    default => 'gray',
                }),
                TextColumn::make('allocatedTrade.name')->label('Allocated trade'),
                TextColumn::make('tradeGroup.code')->label('Group'),
                TextColumn::make('payment_check')
                    ->label('Registration fee')
                    ->state(function (CvsaeApplication $record): string {
                        try {
                            $registrationPortal = app(RegistrationPortalService::class);
                            if ($registrationPortal->currentAcademicSession() !== $record->academicSession?->name) {
                                return 'Not current session';
                            }

                            return $registrationPortal->hasPaidRegistrationFees($record->registration_account_id, $record->academicSession->name)
                                ? 'Verified'
                                : 'Not verified';
                        } catch (Throwable) {
                            return 'Unavailable';
                        }
                    })
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Verified' ? 'success' : 'warning'),
                TextColumn::make('submitted_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('academic_session_id')
                    ->label('Academic session')
                    ->relationship('academicSession', 'name'),
                SelectFilter::make('department')
                    ->label('Department')
                    ->multiple()
                    ->searchable()
                    ->options(fn (): array => CvsaeApplication::query()
                        ->whereNotNull('department')
                        ->where('department', '!=', '')
                        ->distinct()
                        ->orderBy('department')
                        ->pluck('department', 'department')
                        ->all()),
                SelectFilter::make('first_choice_trade_id')
                    ->label('Selected trade')
                    ->relationship('firstChoiceTrade', 'name')
                    ->multiple()
                    ->searchable()
                    ->preload(),
                SelectFilter::make('allocated_trade_id')
                    ->label('Allocated trade')
                    ->relationship('allocatedTrade', 'name')
                    ->multiple()
                    ->searchable()
                    ->preload(),
                SelectFilter::make('trade_group_id')
                    ->label('Allocated group')
                    ->relationship('tradeGroup', 'code', fn (Builder $query): Builder => $query->with('trade'))
                    ->getOptionLabelFromRecordUsing(fn (TradeGroup $record): string => $record->trade
                        ? "{$record->trade->name} - Group {$record->code}"
                        : "Group {$record->code}")
                    ->multiple()
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')->options([
                    'draft' => 'Draft',
                    'allocated' => 'Allocated',
                    'waitlisted' => 'Waitlisted',
                    'seat_offered' => 'Seat offered',
                    'waitlist_declined' => 'Offer declined',
                ]),
                SelectFilter::make('application_type')->options(CvsaeApplication::APPLICATION_TYPES),
                SelectFilter::make('student_programme')
                    ->label('Programme')
                    ->options([
                        'regular' => 'Regular',
                        'evening' => 'Evening',
                    ]),
                SelectFilter::make('level')
                    ->options(fn (): array => CvsaeApplication::query()
                        ->whereNotNull('level')
                        ->where('level', '!=', '')
                        ->distinct()
                        ->orderBy('level')
                        ->pluck('level', 'level')
                        ->all()),
                SelectFilter::make('sex')
                    ->options(fn (): array => CvsaeApplication::query()
                        ->whereNotNull('sex')
                        ->where('sex', '!=', '')
                        ->distinct()
                        ->orderBy('sex')
                        ->pluck('sex', 'sex')
                        ->all()),
                Filter::make('submitted_at')
                    ->label('Submission date')
                    ->form([
                        DatePicker::make('from')->label('Submitted from'),
                        DatePicker::make('until')->label('Submitted until'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(
                            $data['from'] ?? null,
                            fn (Builder $query, string $date): Builder => $query->whereDate('submitted_at', '>=', $date),
                        )
                        ->when(
                            $data['until'] ?? null,
                            fn (Builder $query, string $date): Builder => $query->whereDate('submitted_at', '<=', $date),
                        )),
            ])
            ->defaultSort('submitted_at', 'desc')
            ->recordActions([ViewAction::make()])
            ->toolbarActions([]);
    }
}
