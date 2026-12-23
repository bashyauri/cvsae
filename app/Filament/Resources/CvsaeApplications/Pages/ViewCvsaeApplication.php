<?php

namespace App\Filament\Resources\CvsaeApplications\Pages;

use App\Filament\Resources\CvsaeApplications\CvsaeApplicationResource;
use App\Models\CvsaeApplication;
use App\Models\Student;
use App\Models\Trade;
use App\Models\TradeCapacity;
use App\Models\TradeGroup;
use App\Models\TradeWaitlistEntry;
use App\Services\Cvsae\StudentPasswordResetService;
use App\Services\Cvsae\TradeAllocationService;
use App\Services\RegistrationPortal\RegistrationPortalService;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ViewCvsaeApplication extends ViewRecord
{
    protected static string $resource = CvsaeApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('correctStudentDetails')
                ->label('Correct student details')
                ->icon('heroicon-o-pencil-square')
                ->color('warning')
                ->authorize(fn (): bool => auth()->user()->can('Update:CvsaeApplication'))
                ->modalWidth('2xl')
                ->modalDescription('Use this for an authorised staff correction, including when the student has not submitted a correction request. Changes apply to the CVSAE application record and are recorded in staff notes.')
                ->schema([
                    TextInput::make('surname')
                        ->default(fn (): string => $this->record->surname)
                        ->required()
                        ->maxLength(50),
                    TextInput::make('other_names')
                        ->label('Other names')
                        ->default(fn (): string => $this->record->other_names)
                        ->required()
                        ->maxLength(100),
                    TextInput::make('department')
                        ->default(fn (): ?string => $this->record->department)
                        ->maxLength(100),
                    Select::make('level')
                        ->options(fn (): array => $this->levelOptions())
                        ->searchable()
                        ->default(fn (): ?string => $this->record->level)
                        ->nullable(),
                    TextInput::make('sex')
                        ->default(fn (): ?string => $this->record->sex)
                        ->maxLength(20),
                    DatePicker::make('date_of_birth')
                        ->default(fn (): ?string => $this->record->date_of_birth)
                        ->required(),
                    TextInput::make('phone_number')
                        ->tel()
                        ->default(fn (): string => $this->record->phone_number)
                        ->required()
                        ->maxLength(20),
                    TextInput::make('email')
                        ->label('Email address')
                        ->email()
                        ->default(fn (): ?string => $this->record->email)
                        ->nullable()
                        ->maxLength(200),
                    Select::make('student_programme')
                        ->label('Student programme')
                        ->options(['regular' => 'Regular', 'evening' => 'Evening'])
                        ->default(fn (): string => $this->record->student_programme)
                        ->live()
                        ->afterStateUpdated(function (callable $set): void {
                            $set('group_id', null);
                        })
                        ->required(),
                    Select::make('application_type')
                        ->label('Application type')
                        ->options(CvsaeApplication::APPLICATION_TYPES)
                        ->default(fn (): string => $this->record->application_type)
                        ->live()
                        ->required(),
                    Select::make('carry_over_trade')
                        ->label('Carry-over trade')
                        ->options(fn (): array => $this->carryOverTradeOptions())
                        ->default(fn (): string => $this->record->carry_over_trade ?? '__none__')
                        ->nullable()
                        ->visible(fn (callable $get): bool => $get('application_type') !== 'spillover'),
                    Select::make('trade_id')
                        ->label('Allocated trade')
                        ->default(fn (): ?int => $this->record->allocated_trade_id === null ? null : (int) $this->record->allocated_trade_id)
                        ->options(fn (): array => $this->tradeOptions())
                        ->searchable()
                        ->live()
                        ->required(),
                    Select::make('group_id')
                        ->label('Timetable group')
                        ->default(fn (): ?int => $this->record->trade_group_id === null ? null : (int) $this->record->trade_group_id)
                        ->options(fn (callable $get): array => $this->groupOptions($get('trade_id'), $get('student_programme')))
                        ->searchable()
                        ->required(),
                    FileUpload::make('passport_photo')
                        ->label('Passport photograph')
                        ->default(fn (): ?string => $this->record->uploaded_passport_path)
                        ->image()
                        ->acceptedFileTypes(['image/jpeg', 'image/png'])
                        ->maxSize(2048)
                        ->imageEditor()
                        ->disk('local')
                        ->directory(fn (): string => 'passports/'.(Student::query()
                            ->where('registration_account_id', $this->record->registration_account_id)
                            ->value('id') ?? $this->record->registration_account_id))
                        ->visibility('private')
                        ->helperText('Leave unchanged to keep the current uploaded photo. JPG or PNG, up to 2 MB.'),
                    Textarea::make('reason')
                        ->label('Correction reason')
                        ->required()
                        ->minLength(10)
                        ->maxLength(2000)
                        ->columnSpanFull(),
                ])
                ->requiresConfirmation()
                ->action(function (array $data): void {
                    $applicationId = (int) $this->record->getKey();
                    $newPhotoPath = $data['passport_photo'] ?? null;
                    $oldPhotoPath = CvsaeApplication::query()->whereKey($applicationId)->value('uploaded_passport_path');

                    DB::transaction(function () use ($applicationId, $data, $newPhotoPath): void {
                        $application = CvsaeApplication::query()->lockForUpdate()->findOrFail($applicationId);
                        $oldProgramme = $application->student_programme;
                        $oldTradeId = $application->allocated_trade_id === null ? null : (int) $application->allocated_trade_id;
                        $oldGroupId = $application->trade_group_id === null ? null : (int) $application->trade_group_id;
                        $oldDetails = [
                            'surname' => $application->surname,
                            'other_names' => $application->other_names,
                            'department' => $application->department,
                            'level' => $application->level,
                            'sex' => $application->sex,
                            'date_of_birth' => $application->date_of_birth,
                            'phone_number' => $application->phone_number,
                            'email' => $application->email,
                        ];
                        $newDetails = [
                            'surname' => $data['surname'],
                            'other_names' => $data['other_names'],
                            'department' => $data['department'] ?? null,
                            'level' => $data['level'] ?? null,
                            'sex' => $data['sex'] ?? null,
                            'date_of_birth' => $data['date_of_birth'],
                            'phone_number' => $data['phone_number'],
                            'email' => $data['email'] ?? null,
                        ];
                        $changes = [];

                        foreach ($newDetails as $field => $value) {
                            if ($oldDetails[$field] !== $value) {
                                $changes[] = ucfirst(str_replace('_', ' ', $field)).' changed from '.($oldDetails[$field] ?? 'blank').' to '.($value ?? 'blank');
                            }
                        }

                        $newProgramme = $data['student_programme'];
                        $newApplicationType = $data['application_type'];
                        $newCarryOverTrade = $newApplicationType === 'spillover' || ($data['carry_over_trade'] ?? null) === '__none__'
                            ? null
                            : ($data['carry_over_trade'] ?? null);
                        $newTradeId = (int) $data['trade_id'];
                        $newGroupId = (int) $data['group_id'];

                        if ($application->student_programme !== $newProgramme) {
                            $changes[] = 'Student programme changed from '.ucfirst($application->student_programme).' to '.ucfirst($newProgramme);
                        }
                        if ($application->application_type !== $newApplicationType) {
                            $changes[] = 'Application type changed from '.($application->applicationTypeLabel()).' to '.(CvsaeApplication::APPLICATION_TYPES[$newApplicationType] ?? $newApplicationType);
                        }
                        if ($application->carry_over_trade !== $newCarryOverTrade) {
                            $changes[] = 'Carry-over trade changed from '.($application->carry_over_trade ?? 'none').' to '.($newCarryOverTrade ?? 'none');
                        }
                        if ((int) $application->allocated_trade_id !== $newTradeId || (int) $application->trade_group_id !== $newGroupId) {
                            $changes[] = 'Allocation changed to trade '.$newTradeId.', group '.$newGroupId;
                        }

                        if ($newPhotoPath !== null && $newPhotoPath !== $application->uploaded_passport_path) {
                            $changes[] = 'Passport photograph replaced';
                            $application->uploaded_passport_path = $newPhotoPath;
                        }

                        $application->fill($newDetails);
                        $application->student_programme = $newProgramme;
                        $application->application_type = $newApplicationType;
                        $application->carry_over_trade = $newCarryOverTrade;
                        $auditEntry = now()->toDateTimeString().' — '.auth()->user()->name.': '.trim($data['reason']);
                        if ($changes !== []) {
                            $auditEntry .= ' Changes: '.implode('; ', $changes).'.';
                        }
                        $application->staff_notes = trim(($application->staff_notes ?? '')."\n".$auditEntry);
                        $application->save();

                        if ($oldTradeId !== $newTradeId || $oldGroupId !== $newGroupId || $oldProgramme !== $newProgramme) {
                            TradeWaitlistEntry::query()
                                ->where('cvsae_application_id', $application->getKey())
                                ->where('status', 'waiting')
                                ->update(['status' => 'cancelled', 'responded_at' => now()]);

                            app(TradeAllocationService::class)->manuallyAllocate(
                                $application,
                                $newTradeId,
                                $newGroupId,
                                auth()->user(),
                                trim($data['reason']),
                            );
                        }
                    }, 3);

                    if ($newPhotoPath !== null && $oldPhotoPath !== null && $oldPhotoPath !== $newPhotoPath) {
                        Storage::disk('local')->delete($oldPhotoPath);
                    }

                    $this->record->refresh();
                    $this->refreshFormData([
                        'surname', 'other_names', 'department', 'level', 'sex', 'date_of_birth',
                        'phone_number', 'email', 'uploaded_passport_path', 'staff_notes',
                        'student_programme', 'application_type', 'carry_over_trade', 'allocated_trade_id', 'trade_group_id',
                    ]);

                    Notification::make()
                        ->success()
                        ->title('Student details corrected')
                        ->body('The CVSAE application has been updated and the correction recorded in staff notes.')
                        ->send();
                }),
            Action::make('resetStudentPassword')
                ->label('Staff-assisted password reset')
                ->color('danger')
                ->authorize(fn (): bool => auth()->user()->can('ResetStudentPassword'))
                ->schema([
                    Checkbox::make('identity_verified')
                        ->label('I verified the student’s identity and confirmed the registration portal phone number is current.')
                        ->accepted()
                        ->required(),
                    Textarea::make('reason')
                        ->label('Reset reason')
                        ->required()
                        ->minLength(10)
                        ->maxLength(1000),
                ])
                ->requiresConfirmation()
                ->action(function (array $data): void {
                    app(StudentPasswordResetService::class)->resetToRegistrationPhone(
                        $this->record,
                        auth()->user(),
                        $data['reason'],
                    );

                    Notification::make()
                        ->success()
                        ->title('Student password reset')
                        ->body('The password is now the phone number on the verified registration record. Provide it to the student privately.')
                        ->send();
                }),
            Action::make('verifyCoordinator')
                ->label('Verify coordinator')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->record->coordinator_verified_at === null && auth()->user()->can('Update:CvsaeApplication'))
                ->action(function (): void {
                    $this->record->update([
                        'coordinator_verified_by' => auth()->id(),
                        'coordinator_name' => auth()->user()->name,
                        'coordinator_verified_at' => now(),
                    ]);
                    $this->refreshFormData(['coordinator_verified_by', 'coordinator_name', 'coordinator_verified_at']);
                }),
            Action::make('allocate')
                ->label('Allocate / reassign')
                ->color('warning')
                ->visible(fn (): bool => auth()->user()->can('Update:CvsaeApplication'))
                ->schema([
                    Select::make('trade_id')
                        ->label('Trade')
                        ->options(fn (): array => TradeCapacity::query()
                            ->with('trade')
                            ->where('academic_session_id', $this->record->academic_session_id)
                            ->get()
                            ->mapWithKeys(fn (TradeCapacity $capacity): array => [$capacity->trade_id => $capacity->trade->name])
                            ->all())
                        ->live()
                        ->required(),
                    Select::make('group_id')
                        ->label('Timetable group')
                        ->options(function (callable $get): array {
                            $tradeId = $get('trade_id');
                            if (! $tradeId) {
                                return [];
                            }

                            $period = $this->record->student_programme === 'regular' ? 'evening' : 'morning';

                            return TradeGroup::query()
                                ->where('academic_session_id', $this->record->academic_session_id)
                                ->where('trade_id', $tradeId)
                                ->where('period', $period)
                                ->orderBy('code')
                                ->get()
                                ->mapWithKeys(fn (TradeGroup $group): array => [$group->id => "Group {$group->code} ({$group->day_of_week})"])
                                ->all();
                        })
                        ->required(),
                    Textarea::make('reason')->required()->maxLength(2000),
                ])
                ->action(function (array $data): void {
                    app(TradeAllocationService::class)->manuallyAllocate(
                        $this->record,
                        (int) $data['trade_id'],
                        (int) $data['group_id'],
                        auth()->user(),
                        $data['reason'],
                    );
                    $this->refreshFormData(['allocated_trade_id', 'trade_group_id', 'allocated_by', 'allocated_at', 'status']);
                }),
            Action::make('releaseAllocation')
                ->label('Release allocation')
                ->color('danger')
                ->visible(fn (): bool => $this->record->allocated_at !== null && auth()->user()->can('Update:CvsaeApplication'))
                ->schema([Textarea::make('reason')->required()->maxLength(2000)])
                ->requiresConfirmation()
                ->action(function (array $data): void {
                    app(TradeAllocationService::class)->releaseAllocation($this->record, auth()->user(), $data['reason']);
                    $this->refreshFormData(['allocated_trade_id', 'trade_group_id', 'allocated_by', 'allocated_at', 'status']);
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

        $currentLevel = trim((string) $this->record->level);
        if ($currentLevel !== '' && ! array_key_exists($currentLevel, $options)) {
            $options[$currentLevel] = $currentLevel.' (current)';
        }

        return $options;
    }

    /** @return array<string, string> */
    private function carryOverTradeOptions(): array
    {
        $options = Trade::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'name');
        $currentValue = $this->record->carry_over_trade;

        if ($currentValue !== null && ! $options->has($currentValue)) {
            $options->put($currentValue, $currentValue.' (current)');
        }

        return ['__none__' => 'No carry-over trade'] + $options->all();
    }

    /** @return array<int, string> */
    private function tradeOptions(): array
    {
        return TradeCapacity::query()
            ->with('trade')
            ->where('academic_session_id', $this->record->academic_session_id)
            ->get()
            ->mapWithKeys(function (TradeCapacity $capacity): array {
                $allocated = CvsaeApplication::query()
                    ->where('academic_session_id', $this->record->academic_session_id)
                    ->where('allocated_trade_id', $capacity->trade_id)
                    ->whereNotNull('allocated_at')
                    ->whereKeyNot($this->record->getKey())
                    ->count();
                $offered = TradeWaitlistEntry::query()
                    ->where('academic_session_id', $this->record->academic_session_id)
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

    /** @return array<int, string> */
    private function groupOptions(mixed $tradeId, mixed $programme): array
    {
        if (! is_numeric($tradeId) || ! in_array($programme, ['regular', 'evening'], true)) {
            return [];
        }

        $period = $programme === 'regular' ? 'evening' : 'morning';

        return TradeGroup::query()
            ->where('academic_session_id', $this->record->academic_session_id)
            ->where('trade_id', (int) $tradeId)
            ->where('period', $period)
            ->orderBy('code')
            ->get()
            ->mapWithKeys(function (TradeGroup $group): array {
                $allocated = CvsaeApplication::query()
                    ->where('trade_group_id', $group->getKey())
                    ->whereNotNull('allocated_at')
                    ->whereKeyNot($this->record->getKey())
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
}
