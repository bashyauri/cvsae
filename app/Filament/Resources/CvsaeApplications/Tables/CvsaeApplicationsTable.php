<?php

namespace App\Filament\Resources\CvsaeApplications\Tables;

use App\Models\CvsaeApplication;
use App\Models\TradeGroup;
use App\Models\TradeWaitlistEntry;
use App\Services\Cvsae\TradeAllocationService;
use App\Services\RegistrationPortal\RegistrationPortalService;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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
                TextColumn::make('group_assignment')
                    ->label('Group assignment')
                    ->state(fn (CvsaeApplication $record): string => match (true) {
                        $record->allocated_at !== null && $record->trade_group_id !== null => 'Assigned to group',
                        $record->status === 'seat_offered' => 'Offer sent — awaiting response',
                        $record->status === 'waitlisted' => 'Waitlisted — no group yet',
                        $record->status === 'waitlist_declined' => 'Offer declined — no group',
                        $record->status === 'draft' => 'Draft — not submitted',
                        $record->status === 'withdrawn' => 'Withdrawn — allocation released',
                        default => 'Needs group assignment',
                    })
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        $state === 'Assigned to group' => 'success',
                        str_starts_with($state, 'Waitlisted') || str_starts_with($state, 'Offer sent') => 'warning',
                        str_starts_with($state, 'Offer declined') || str_starts_with($state, 'Needs group') => 'danger',
                        default => 'gray',
                    }),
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
                    'submitted' => 'Submitted',
                    'allocated' => 'Allocated',
                    'waitlisted' => 'Waitlisted',
                    'seat_offered' => 'Seat offered',
                    'waitlist_declined' => 'Offer declined',
                    'withdrawn' => 'Withdrawn',
                ]),
                TernaryFilter::make('has_group_assignment')
                    ->label('Group assignment')
                    ->placeholder('All applications')
                    ->trueLabel('Assigned to a group')
                    ->falseLabel('No group assigned')
                    ->queries(
                        true: fn (Builder $query): Builder => $query
                            ->whereNotNull('allocated_at')
                            ->whereNotNull('trade_group_id'),
                        false: fn (Builder $query): Builder => $query->where(fn (Builder $query): Builder => $query
                            ->whereNull('allocated_at')
                            ->orWhereNull('trade_group_id')),
                        blank: fn (Builder $query): Builder => $query,
                    ),
                SelectFilter::make('application_type')->options(CvsaeApplication::APPLICATION_TYPES),
                SelectFilter::make('student_programme')
                    ->label('Programme')
                    ->options([
                        'regular' => 'Regular',
                        'evening' => 'Evening',
                    ]),
                SelectFilter::make('level')
                    ->label('Level')
                    ->options(fn (): array => self::levelFilterOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        $level = $data['value'] ?? null;

                        if ($level === null || $level === '') {
                            return $query;
                        }

                        $aliases = self::levelAliases()[$level] ?? null;
                        if ($aliases !== null) {
                            return $query->whereRaw(
                                "UPPER(REPLACE(REPLACE(REPLACE(TRIM(level), ' ', ''), '-', ''), '_', '')) IN (".implode(', ', array_fill(0, count($aliases), '?')).')',
                                $aliases,
                            );
                        }

                        return $query->where('level', $level);
                    }),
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
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('assignSelectedToGroup')
                        ->label('Assign selected to one group')
                        ->color('warning')
                        ->schema(function (Collection $records): array {
                            $sessionIds = $records->pluck('academic_session_id')->unique();
                            $programmes = $records->pluck('student_programme')->unique();
                            $canChooseGroup = $sessionIds->count() === 1
                                && $programmes->count() === 1
                                && in_array($programmes->first(), ['regular', 'evening'], true);
                            $options = [];

                            if ($canChooseGroup) {
                                $period = $programmes->first() === 'regular' ? 'evening' : 'morning';
                                $groups = TradeGroup::query()
                                    ->with('trade')
                                    ->where('academic_session_id', $sessionIds->first())
                                    ->where('period', $period)
                                    ->orderBy('trade_id')
                                    ->orderBy('code')
                                    ->get();

                                foreach ($groups as $group) {
                                    $allocated = CvsaeApplication::query()
                                        ->where('trade_group_id', $group->id)
                                        ->whereNotNull('allocated_at')
                                        ->count();
                                    $offered = TradeWaitlistEntry::query()
                                        ->where('offered_group_id', $group->id)
                                        ->where('status', 'offered')
                                        ->count();
                                    $remaining = max(0, (int) $group->capacity - $allocated - $offered);
                                    $options[$group->id] = "{$group->trade->name} — Group {$group->code} ({$group->day_of_week}, {$period}; {$remaining} of {$group->capacity} places left)";
                                }
                            }

                            return [
                                Select::make('group_id')
                                    ->label('Destination group')
                                    ->options($options)
                                    ->searchable()
                                    ->required()
                                    ->disabled(! $canChooseGroup)
                                    ->helperText($canChooseGroup
                                        ? 'All selected students must fit in this group. Regular students attend in the evening; Evening students attend in the morning.'
                                        : 'Filter and select applications from one academic session and one programme before assigning them together.'),
                                Textarea::make('reason')
                                    ->label('Reason for group assignment')
                                    ->required()
                                    ->minLength(10)
                                    ->maxLength(2000),
                            ];
                        })
                        ->requiresConfirmation()
                        ->authorize(fn (): bool => auth()->user()?->can('Update:CvsaeApplication') ?? false)
                        ->authorizeIndividualRecords('update')
                        ->action(function (Collection $records, array $data, TradeAllocationService $allocation): void {
                            $sessionIds = $records->pluck('academic_session_id')->unique();
                            $programmes = $records->pluck('student_programme')->unique();

                            if ($sessionIds->count() !== 1
                                || $programmes->count() !== 1
                                || ! in_array($programmes->first(), ['regular', 'evening'], true)) {
                                throw ValidationException::withMessages([
                                    'group_id' => 'Select applications from one academic session and one programme at a time.',
                                ]);
                            }

                            $period = $programmes->first() === 'regular' ? 'evening' : 'morning';
                            $group = TradeGroup::query()
                                ->with('trade')
                                ->whereKey($data['group_id'])
                                ->where('academic_session_id', $sessionIds->first())
                                ->where('period', $period)
                                ->first();

                            if ($group === null) {
                                throw ValidationException::withMessages([
                                    'group_id' => 'Choose a group that matches the selected students’ session and timetable.',
                                ]);
                            }

                            $actor = auth()->user();
                            if ($actor === null) {
                                throw ValidationException::withMessages(['group_id' => 'Your staff session expired. Sign in and try again.']);
                            }

                            try {
                                DB::transaction(function () use ($records, $group, $actor, $data, $allocation): void {
                                    foreach ($records as $record) {
                                        $allocation->manuallyAllocate(
                                            $record,
                                            (int) $group->trade_id,
                                            (int) $group->id,
                                            $actor,
                                            $data['reason'],
                                        );
                                    }
                                }, 3);
                            } catch (ValidationException $exception) {
                                throw ValidationException::withMessages([
                                    'group_id' => collect($exception->errors())->flatten()->first() ?? 'The selected students could not all be assigned to this group.',
                                ]);
                            }

                            Notification::make()
                                ->success()
                                ->title('Applications assigned to group')
                                ->body($records->count().' applications were assigned to '.$group->trade->name.', Group '.$group->code.'.')
                                ->send();
                        }),
                ]),
            ]);
    }

    /** @return array<string, string> */
    private static function levelFilterOptions(): array
    {
        try {
            $levels = app(RegistrationPortalService::class)->availableLevels();
        } catch (Throwable) {
            $levels = [];
        }

        $applicationLevels = CvsaeApplication::query()
            ->whereNotNull('level')
            ->where('level', '!=', '')
            ->distinct()
            ->orderBy('level')
            ->pluck('level', 'level')
            ->all();
        $levels += $applicationLevels;
        $options = [];
        $aliasesByCanonical = self::levelAliases();
        $knownAliases = [];

        foreach ($aliasesByCanonical as $canonical => $aliases) {
            $knownAliases = [...$knownAliases, ...$aliases];

            foreach ($levels as $level) {
                if (in_array(self::normalizeLevel($level), $aliases, true)) {
                    $options[$canonical] = $canonical;
                    break;
                }
            }
        }

        foreach ($levels as $level) {
            if (! in_array(self::normalizeLevel($level), $knownAliases, true)) {
                $options[$level] = $level;
            }
        }

        ksort($options, SORT_NATURAL | SORT_FLAG_CASE);

        return $options;
    }

    /** @return array<string, list<string>> */
    private static function levelAliases(): array
    {
        return [
            'ND1' => ['ND1', 'NDI'],
            'ND2' => ['ND2', 'NDII'],
            'HND1' => ['HND1', 'HNDI'],
            'HND2' => ['HND2', 'HNDII'],
        ];
    }

    private static function normalizeLevel(string $level): string
    {
        return str_replace([' ', '-', '_'], '', mb_strtoupper(trim($level)));
    }
}
