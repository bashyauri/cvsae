<?php

namespace App\Filament\Resources\ApplicationCorrectionRequests\Pages;

use App\Filament\Resources\ApplicationCorrectionRequests\ApplicationCorrectionRequestResource;
use App\Models\ApplicationCorrectionRequest;
use App\Models\CvsaeApplication;
use App\Models\Trade;
use App\Models\TradeCapacity;
use App\Models\TradeGroup;
use App\Models\TradeWaitlistEntry;
use App\Services\Cvsae\TradeAllocationService;
use App\Services\RegistrationPortal\RegistrationPortalService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ViewApplicationCorrectionRequest extends ViewRecord
{
    protected static string $resource = ApplicationCorrectionRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('approveAndReallocate')
                ->label('Approve & apply correction')
                ->color('success')
                ->icon('heroicon-o-check-circle')
                ->authorize(fn (): bool => auth()->user()->can('Update:ApplicationCorrectionRequest')
                    && auth()->user()->can('Update:CvsaeApplication'))
                ->visible(fn (): bool => $this->record->status === 'pending'
                    && $this->record->application?->allocated_at !== null)
                ->modalWidth('2xl')
                ->modalDescription('Update student details, date of birth, or photo as needed, correct application details, then choose the eligible trade and group. Timetable rules and capacity are checked when you apply the correction.')
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])
                        ->schema([
                            TextInput::make('student')
                                ->label('Student')
                                ->default(fn (): string => trim($this->record->application->matric_no.' - '.$this->record->application->surname.' '.$this->record->application->other_names))
                                ->disabled()
                                ->dehydrated(false)
                                ->columnSpanFull(),
                            TextInput::make('current_allocation')
                                ->label('Current allocation')
                                ->default(fn (): string => $this->currentAllocationLabel())
                                ->disabled()
                                ->dehydrated(false)
                                ->columnSpanFull(),
                            TextInput::make('surname')
                                ->label('Surname')
                                ->default(fn (): string => $this->record->application->surname)
                                ->required()
                                ->maxLength(50),
                            TextInput::make('other_names')
                                ->label('Other names')
                                ->default(fn (): string => $this->record->application->other_names)
                                ->required()
                                ->maxLength(100),
                            TextInput::make('department')
                                ->label('Department')
                                ->default(fn (): ?string => $this->record->application->department)
                                ->maxLength(100),
                            Select::make('level')
                                ->label('Level')
                                ->options(fn (): array => $this->levelOptions())
                                ->default(fn (): ?string => $this->record->application->level)
                                ->searchable()
                                ->nullable(),
                            TextInput::make('sex')
                                ->label('Sex')
                                ->default(fn (): ?string => $this->record->application->sex)
                                ->maxLength(20),
                            DatePicker::make('date_of_birth')
                                ->label('Date of birth')
                                ->default(fn (): ?string => $this->record->application->date_of_birth)
                                ->required(),
                            TextInput::make('phone_number')
                                ->label('Phone number')
                                ->tel()
                                ->default(fn (): string => $this->record->application->phone_number)
                                ->required()
                                ->maxLength(20),
                            TextInput::make('email')
                                ->label('Email address')
                                ->email()
                                ->default(fn (): ?string => $this->record->application->email)
                                ->nullable()
                                ->maxLength(200),
                            FileUpload::make('passport_photo')
                                ->label('Replace passport photograph (optional)')
                                ->default(fn (): ?string => $this->record->application->uploaded_passport_path)
                                ->image()
                                ->acceptedFileTypes(['image/jpeg', 'image/png'])
                                ->maxSize(2048)
                                ->imageEditor()
                                ->disk('local')
                                ->directory('passports/'.$this->record->student_id)
                                ->visibility('private')
                                ->helperText('Leave empty to keep the current photo. JPG or PNG, up to 2 MB.'),
                            Select::make('student_programme')
                                ->label('Student programme')
                                ->options(['regular' => 'Regular', 'evening' => 'Evening'])
                                ->default(fn (): string => $this->record->application->student_programme)
                                ->live()
                                ->afterStateUpdated(function (callable $set, callable $get): void {
                                    $set('group_id', null);
                                    $set('cvsae_timetable', $this->timetableLabel($get('student_programme')));
                                })
                                ->rules(['required', Rule::in(['regular', 'evening'])]),
                            Select::make('application_type')
                                ->label('Application type')
                                ->options(CvsaeApplication::APPLICATION_TYPES)
                                ->default(fn (): string => $this->record->application->application_type)
                                ->live()
                                ->required()
                                ->rules(['required', Rule::in(array_keys(CvsaeApplication::APPLICATION_TYPES))]),
                            Select::make('carry_over_trade')
                                ->label('Carry-over trade')
                                ->options(fn (): array => $this->carryOverTradeOptions())
                                ->default(fn (): string => $this->record->application->carry_over_trade ?? '__none__')
                                ->placeholder('Select carry-over trade')
                                ->nullable()
                                ->rules(['nullable', 'string', 'max:100'])
                                ->searchable()
                                ->visible(fn (callable $get): bool => $get('application_type') !== 'spillover')
                                ->helperText('Leave this blank to remove the carry-over trade.'),
                            TextInput::make('cvsae_timetable')
                                ->label('CVSAE class time and eligible groups')
                                ->default(fn (): string => $this->timetableLabel($this->record->application->student_programme))
                                ->disabled()
                                ->dehydrated(false)
                                ->columnSpanFull(),
                            Select::make('trade_id')
                                ->label('New trade')
                                ->default(fn (): int => (int) $this->record->application->allocated_trade_id)
                                ->options(fn (): array => $this->tradeOptions())
                                ->searchable()
                                ->live()
                                ->afterStateUpdated(function (callable $set): void {
                                    $set('group_id', null);
                                })
                                ->required(),
                            Select::make('group_id')
                                ->label('New timetable group')
                                ->default(fn (): int => (int) $this->record->application->trade_group_id)
                                ->options(fn (callable $get): array => $this->groupOptions($get('trade_id'), $get('student_programme')))
                                ->searchable()
                                ->required()
                                ->helperText(fn (callable $get): string => $this->timetableLabel($get('student_programme')).'. Choose another trade or programme if no groups appear.'),
                            Textarea::make('reason')
                                ->label('Reason for the change')
                                ->default(fn (): string => trim($this->record->requested_correction))
                                ->required()
                                ->minLength(10)
                                ->maxLength(2000)
                                ->columnSpanFull(),
                        ]),
                ])
                ->action(function (array $data, TradeAllocationService $allocation): void {
                    $requestId = (int) $this->record->getKey();
                    $actor = auth()->user();

                    DB::transaction(function () use ($requestId, $data, $allocation, $actor): void {
                        $request = ApplicationCorrectionRequest::query()
                            ->lockForUpdate()
                            ->findOrFail($requestId);

                        if ($request->status !== 'pending') {
                            throw ValidationException::withMessages([
                                'request' => 'This correction request has already been reviewed.',
                            ]);
                        }

                        $application = CvsaeApplication::query()
                            ->lockForUpdate()
                            ->findOrFail($request->cvsae_application_id);

                        if ($application->allocated_at === null) {
                            throw ValidationException::withMessages([
                                'allocation' => 'This application no longer has an allocation to reassign.',
                            ]);
                        }

                        $oldProgramme = $application->student_programme;
                        $oldApplicationType = $application->application_type;
                        $oldCarryOverTrade = $application->carry_over_trade;
                        $oldTradeId = (int) $application->allocated_trade_id;
                        $oldGroupId = (int) $application->trade_group_id;
                        $oldDateOfBirth = $application->date_of_birth;
                        $oldPhotoPath = $application->uploaded_passport_path;
                        $oldStudentDetails = [
                            'surname' => $application->surname,
                            'other_names' => $application->other_names,
                            'department' => $application->department,
                            'level' => $application->level,
                            'sex' => $application->sex,
                            'date_of_birth' => $oldDateOfBirth,
                            'phone_number' => $application->phone_number,
                            'email' => $application->email,
                        ];
                        $newProgramme = $data['student_programme'];
                        $newApplicationType = $data['application_type'];
                        $newCarryOverTrade = $newApplicationType === 'spillover' || ($data['carry_over_trade'] ?? null) === '__none__'
                            ? null
                            : ($data['carry_over_trade'] ?? null);
                        $newTradeId = (int) $data['trade_id'];
                        $newGroupId = (int) $data['group_id'];
                        $newPhotoPath = $data['passport_photo'] ?? null;
                        $newDateOfBirth = $data['date_of_birth'];
                        $auditNotes = trim($data['reason']);
                        $changes = [];

                        $newStudentDetails = [
                            'surname' => $data['surname'],
                            'other_names' => $data['other_names'],
                            'department' => $data['department'] ?? null,
                            'level' => $data['level'] ?? null,
                            'sex' => $data['sex'] ?? null,
                            'date_of_birth' => $newDateOfBirth,
                            'phone_number' => $data['phone_number'],
                            'email' => $data['email'] ?? null,
                        ];

                        foreach ($newStudentDetails as $field => $value) {
                            $oldValue = $oldStudentDetails[$field];
                            if ($oldValue !== $value) {
                                $changes[] = ucfirst(str_replace('_', ' ', $field)).' changed from '.($oldValue ?? 'blank').' to '.($value ?? 'blank');
                            }
                        }

                        if ($newPhotoPath !== null && $oldPhotoPath !== $newPhotoPath) {
                            $changes[] = 'Passport photograph replaced';
                        }

                        if ($newCarryOverTrade !== null
                            && $newCarryOverTrade !== $oldCarryOverTrade
                            && ! Trade::query()->where('name', $newCarryOverTrade)->where('is_active', true)->exists()) {
                            throw ValidationException::withMessages([
                                'carry_over_trade' => 'Choose an active trade or clear the carry-over trade.',
                            ]);
                        }

                        if ($oldProgramme !== $newProgramme) {
                            $changes[] = 'Programme changed from '.ucfirst($oldProgramme).' to '.ucfirst($newProgramme);
                        }

                        if ($oldApplicationType !== $newApplicationType) {
                            $changes[] = 'Application type changed from '
                                .(CvsaeApplication::APPLICATION_TYPES[$oldApplicationType] ?? $oldApplicationType)
                                .' to '
                                .(CvsaeApplication::APPLICATION_TYPES[$newApplicationType] ?? $newApplicationType);
                        }

                        if ($oldCarryOverTrade !== $newCarryOverTrade) {
                            $changes[] = $newCarryOverTrade === null
                                ? "Carry-over trade removed (was {$oldCarryOverTrade})"
                                : 'Carry-over trade changed from '.($oldCarryOverTrade ?? 'none').' to '.$newCarryOverTrade;
                        }

                        if ($changes !== []) {
                            $auditNotes .= "\n".implode('. ', $changes).'.';
                        }

                        $application->student_programme = $newProgramme;
                        $application->application_type = $newApplicationType;
                        $application->carry_over_trade = $newCarryOverTrade;
                        $application->fill($newStudentDetails);
                        if ($newPhotoPath !== null) {
                            $application->uploaded_passport_path = $newPhotoPath;
                        }
                        $application->save();

                        $allocationChanged = $oldProgramme !== $newProgramme
                            || $oldTradeId !== $newTradeId
                            || $oldGroupId !== $newGroupId;

                        if ($allocationChanged) {
                            $allocation->manuallyAllocate(
                                $application,
                                $newTradeId,
                                $newGroupId,
                                $actor,
                                $auditNotes,
                            );
                        }

                        $request->update([
                            'status' => 'approved',
                            'reviewed_by' => $actor->id,
                            'reviewer_notes' => $auditNotes,
                            'reviewed_at' => now(),
                        ]);

                        if ($newPhotoPath !== null && $oldPhotoPath !== null && $oldPhotoPath !== $newPhotoPath) {
                            Storage::disk('local')->delete($oldPhotoPath);
                        }
                    }, 3);

                    $this->record->refresh();
                    $this->refreshFormData(['status', 'reviewed_by', 'reviewer_notes', 'reviewed_at']);

                    Notification::make()
                        ->success()
                        ->title('Correction applied')
                        ->body('The correction was applied and the request was marked approved.')
                        ->send();
                }),
            Action::make('rejectRequest')
                ->label('Reject request')
                ->color('danger')
                ->icon('heroicon-o-x-circle')
                ->authorize(fn (): bool => auth()->user()->can('Update:ApplicationCorrectionRequest'))
                ->visible(fn (): bool => $this->record->status === 'pending')
                ->schema([
                    Textarea::make('reviewer_notes')
                        ->label('Reason for rejection')
                        ->required()
                        ->minLength(10)
                        ->maxLength(2000),
                ])
                ->action(function (array $data): void {
                    DB::transaction(function () use ($data): void {
                        $request = ApplicationCorrectionRequest::query()
                            ->lockForUpdate()
                            ->findOrFail($this->record->getKey());

                        if ($request->status !== 'pending') {
                            throw ValidationException::withMessages([
                                'request' => 'This correction request has already been reviewed.',
                            ]);
                        }

                        $request->update([
                            'status' => 'rejected',
                            'reviewed_by' => auth()->id(),
                            'reviewer_notes' => $data['reviewer_notes'],
                            'reviewed_at' => now(),
                        ]);
                    }, 3);

                    $this->record->refresh();
                    $this->refreshFormData(['status', 'reviewed_by', 'reviewer_notes', 'reviewed_at']);

                    Notification::make()
                        ->success()
                        ->title('Request rejected')
                        ->body('The rejection and staff note have been recorded.')
                        ->send();
                }),
        ];
    }

    /** @return array<string, string> */
    private function levelOptions(): array
    {
        try {
            $options = app(RegistrationPortalService::class)->availableLevels();
        } catch (Throwable) {
            $options = [];
        }

        $currentLevel = trim((string) $this->record->application->level);
        if ($currentLevel !== '' && ! array_key_exists($currentLevel, $options)) {
            $options[$currentLevel] = $currentLevel.' (current)';
        }

        return $options;
    }

    /** @return array<int, string> */
    private function tradeOptions(): array
    {
        $application = $this->record->application;

        return TradeCapacity::query()
            ->with('trade')
            ->where('academic_session_id', $application->academic_session_id)
            ->get()
            ->mapWithKeys(function (TradeCapacity $capacity) use ($application): array {
                $allocated = CvsaeApplication::query()
                    ->where('academic_session_id', $application->academic_session_id)
                    ->where('allocated_trade_id', $capacity->trade_id)
                    ->whereNotNull('allocated_at')
                    ->whereKeyNot($application->getKey())
                    ->count();
                $offered = TradeWaitlistEntry::query()
                    ->where('academic_session_id', $application->academic_session_id)
                    ->where('trade_id', $capacity->trade_id)
                    ->where('status', 'offered')
                    ->count();
                $places = max(0, (int) $capacity->capacity - $allocated - $offered);

                return $places > 0
                    ? [$capacity->trade_id => "{$capacity->trade->name} ({$places} places available)"]
                    : [];
            })
            ->all();
    }

    /** @return array<string, string> */
    private function carryOverTradeOptions(): array
    {
        $options = Trade::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'name');
        $currentValue = $this->record->application->carry_over_trade;

        if ($currentValue !== null && ! $options->has($currentValue)) {
            $options->put($currentValue, $currentValue.' (current)');
        }

        return ['__none__' => 'No carry-over trade'] + $options->all();
    }

    /** @return array<int, string> */
    private function groupOptions(mixed $tradeId, mixed $programme): array
    {
        if (! is_numeric($tradeId) || ! in_array($programme, ['regular', 'evening'], true)) {
            return [];
        }

        $application = $this->record->application;
        $period = $programme === 'regular' ? 'evening' : 'morning';

        return TradeGroup::query()
            ->where('academic_session_id', $application->academic_session_id)
            ->where('trade_id', (int) $tradeId)
            ->where('period', $period)
            ->orderBy('code')
            ->get()
            ->mapWithKeys(function (TradeGroup $group) use ($application): array {
                $allocated = CvsaeApplication::query()
                    ->where('trade_group_id', $group->getKey())
                    ->whereNotNull('allocated_at')
                    ->whereKeyNot($application->getKey())
                    ->count();
                $offered = TradeWaitlistEntry::query()
                    ->where('offered_group_id', $group->getKey())
                    ->where('status', 'offered')
                    ->count();
                $places = max(0, (int) $group->capacity - $allocated - $offered);

                return $places > 0
                    ? [$group->getKey() => "Group {$group->code} - {$group->day_of_week} - {$places} places"]
                    : [];
            })
            ->all();
    }

    private function timetableLabel(?string $programme): string
    {
        return $programme === 'evening'
            ? 'Morning CVSAE classes, 10:00 am-12:00 pm; Groups A-E'
            : 'Evening CVSAE classes, 4:00-6:00 pm; Groups F-J';
    }

    private function currentAllocationLabel(): string
    {
        $application = $this->record->application;
        $application->loadMissing(['allocatedTrade', 'tradeGroup']);

        if ($application->allocatedTrade === null || $application->tradeGroup === null) {
            return 'No current allocation';
        }

        return "{$application->allocatedTrade->name} - Group {$application->tradeGroup->code} - {$application->tradeGroup->day_of_week}";
    }
}
