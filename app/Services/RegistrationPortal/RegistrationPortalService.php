<?php

namespace App\Services\RegistrationPortal;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegistrationPortalService
{
    /** @return array<string, string> */
    public function availableLevels(): array
    {
        return DB::connection('registration_portal')
            ->table('student_register_form')
            ->whereNotNull('level')
            ->where('level', '!=', '')
            ->distinct()
            ->orderBy('level')
            ->pluck('level')
            ->map(fn (string $level): string => trim($level))
            ->filter(fn (string $level): bool => $level !== '')
            ->unique()
            ->sort()
            ->mapWithKeys(fn (string $level): array => [$level => $level])
            ->all();
    }

    /**
     * Find the authoritative student account and profile by matric number.
     *
     * @return array{
     *     account_id: int,
     *     matric_no: string,
     *     surname: string,
     *     firstname: string,
     *     other_names: string,
     *     department_id: int,
     *     department_name: ?string,
     *     level: ?string,
     *     sex: ?string,
     *     date_of_birth: ?string,
     *     phone_number: string,
     *     email: ?string,
     *     passport_filename: ?string
     * }|null
     */
    public function findStudentByMatricNumber(string $matricNumber): ?array
    {
        $normalizedMatricNumber = Str::upper(trim($matricNumber));

        $account = DB::connection('registration_portal')
            ->table('tb_accountcreation as account')
            ->leftJoin('student_register_form as profile', 'profile.account_id', '=', 'account.account_id')
            ->leftJoin('department', 'department.department_id', '=', 'profile.department_id')
            ->where('account.matric_no', $normalizedMatricNumber)
            ->select([
                'account.account_id',
                'account.matric_no',
                'account.surname',
                'account.firstname',
                'account.m_name',
                'profile.department_id',
                'account.p_number',
                'account.email',
                'department.department_name',
                'profile.level',
                'profile.gender',
                'profile.d_birth',
                'profile.filename',
            ])
            ->first();

        if ($account === null) {
            return null;
        }

        return [
            'account_id' => (int) $account->account_id,
            'matric_no' => (string) $account->matric_no,
            'surname' => (string) $account->surname,
            'firstname' => (string) $account->firstname,
            'other_names' => (string) ($account->m_name ?? ''),
            'department_id' => (int) ($account->department_id ?? 0),
            'department_name' => $account->department_name,
            'level' => $account->level,
            'sex' => $account->gender,
            'date_of_birth' => $this->normalizeDateOfBirth($account->d_birth),
            'phone_number' => (string) $account->p_number,
            'email' => $account->email,
            'passport_filename' => $account->filename,
        ];
    }

    public function normalizeDateOfBirth(?string $dateOfBirth): ?string
    {
        $dateOfBirth = trim((string) $dateOfBirth);

        if ($dateOfBirth === '') {
            return null;
        }

        foreach (['!Y-m-d' => 'Y-m-d', '!d-m-Y' => 'd-m-Y'] as $format => $expectedFormat) {
            $date = \DateTimeImmutable::createFromFormat($format, $dateOfBirth);
            $errors = \DateTimeImmutable::getLastErrors();

            if ($date !== false
                && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
                && $date->format($expectedFormat) === $dateOfBirth) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    public function currentAcademicSession(): ?string
    {
        $session = DB::connection('registration_portal')
            ->table('academicsession_tb')
            ->where('session_status', 1)
            ->value('session');

        return $session === null ? null : (string) $session;
    }

    public function hasPaidRegistrationFees(int $accountId, string $academicSession): bool
    {
        return DB::connection('registration_portal')
            ->table('transaction_tb')
            ->where('account_id', $accountId)
            ->where('resource', 'Registration Fees')
            ->where('status', '01')
            ->where('acad_session', $academicSession)
            ->exists();
    }

    public function passportPhotoPath(?string $filename): ?string
    {
        if ($filename === null || $filename === '' || basename($filename) !== $filename) {
            return null;
        }

        $path = rtrim((string) config('registration_portal.passport_directory'), DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR
            .$filename;

        return is_file($path) ? $path : null;
    }
}
