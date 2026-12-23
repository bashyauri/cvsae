<?php

namespace App\Filament\Pages;

use App\Services\Cvsae\StudentPasswordResetService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class StudentPasswordReset extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $navigationLabel = 'Student Password Reset';

    protected static ?string $title = 'Student Password Reset';

    protected string $view = 'filament.pages.student-password-reset';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('ResetStudentPassword') ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('resetStudentPassword')
                ->label('Reset by matric number')
                ->color('danger')
                ->schema([
                    TextInput::make('matric_no')
                        ->label('Student matric number')
                        ->required()
                        ->maxLength(20)
                        ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : mb_strtoupper(trim($state))),
                    Checkbox::make('identity_verified')
                        ->label('I verified the student’s identity and confirmed the registration phone number is current.')
                        ->accepted()
                        ->required(),
                    Textarea::make('reason')
                        ->label('Reset reason')
                        ->required()
                        ->minLength(10)
                        ->maxLength(1000),
                ])
                ->requiresConfirmation()
                ->action(function (array $data, StudentPasswordResetService $service): void {
                    $service->resetToRegistrationPhoneByMatricNumber(
                        mb_strtoupper(trim($data['matric_no'])),
                        auth()->user(),
                        $data['reason'],
                    );

                    Notification::make()
                        ->success()
                        ->title('Student password reset')
                        ->body('The password is now the phone number on the verified registration record. Provide it to the student privately.')
                        ->send();
                }),
        ];
    }
}
