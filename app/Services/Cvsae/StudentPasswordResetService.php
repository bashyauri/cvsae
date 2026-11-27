<?php

namespace App\Services\Cvsae;

use App\Models\CvsaeApplication;
use App\Models\Student;
use App\Models\User;
use App\Services\RegistrationPortal\RegistrationPortalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class StudentPasswordResetService
{
    public function __construct(private RegistrationPortalService $registrationPortal) {}

    public function resetToRegistrationPhone(CvsaeApplication $application, User $actor, string $reason): void
    {
        try {
            $profile = $this->registrationPortal->findStudentByMatricNumber($application->matric_no);
        } catch (Throwable $exception) {
            Log::warning('CVSAE staff password reset could not verify the registration account.', [
                'application_id' => $application->getKey(),
                'exception' => $exception,
            ]);

            throw ValidationException::withMessages([
                'password_reset' => 'The registration record could not be verified. Try again later or contact CIT.',
            ]);
        }

        if ($profile === null
            || $profile['account_id'] !== (int) $application->registration_account_id
            || $profile['matric_no'] !== $application->matric_no
            || $profile['phone_number'] === '') {
            throw ValidationException::withMessages([
                'password_reset' => 'The student account or phone number could not be verified against the registration record.',
            ]);
        }

        DB::transaction(function () use ($application, $actor, $profile, $reason): void {
            $lockedApplication = CvsaeApplication::query()->lockForUpdate()->findOrFail($application->getKey());

            if ((int) $lockedApplication->registration_account_id !== $profile['account_id']
                || $lockedApplication->matric_no !== $profile['matric_no']) {
                throw ValidationException::withMessages([
                    'password_reset' => 'The application identity no longer matches the registration record.',
                ]);
            }

            $student = Student::query()
                ->where('registration_account_id', $profile['account_id'])
                ->where('matric_no', $profile['matric_no'])
                ->lockForUpdate()
                ->firstOrFail();
            $resetAt = now();

            $student->forceFill([
                'password' => $profile['phone_number'],
                'password_is_phone_default' => true,
                'password_changed_at' => $resetAt,
            ])->save();

            DB::table('student_password_reset_audits')->insert([
                'student_id' => $student->getKey(),
                'cvsae_application_id' => $lockedApplication->getKey(),
                'reset_by' => $actor->getKey(),
                'registration_account_id' => $profile['account_id'],
                'matric_no' => $profile['matric_no'],
                'method' => 'registration_phone',
                'reason' => trim($reason),
                'reset_at' => $resetAt,
                'created_at' => $resetAt,
                'updated_at' => $resetAt,
            ]);
        }, 3);
    }
}
