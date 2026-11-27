<?php

namespace App\Filament\Resources\CvsaeApplications\Pages;

use App\Filament\Resources\CvsaeApplications\CvsaeApplicationResource;
use App\Models\TradeCapacity;
use App\Models\TradeGroup;
use App\Services\Cvsae\StudentPasswordResetService;
use App\Services\Cvsae\TradeAllocationService;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewCvsaeApplication extends ViewRecord
{
    protected static string $resource = CvsaeApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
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
}
