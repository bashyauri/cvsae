<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\ApplicationCorrectionRequest;
use App\Models\CvsaeApplication;
use App\Models\Student;
use App\Models\Trade;
use App\Models\TradeCapacity;
use App\Models\TradeWaitlistEntry;
use App\Services\Cvsae\TradeAllocationService;
use App\Services\RegistrationPortal\RegistrationPortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class CvsaeApplicationController extends Controller
{
    public function edit(RegistrationPortalService $registrationPortal, TradeAllocationService $allocation): View|RedirectResponse
    {
        $student = Auth::guard('student')->user();
        $context = $this->applicantContext($student, $registrationPortal);

        if ($context === null) {
            return redirect()->route('student.portal')->withErrors([
                'application' => 'A current-session Registration Fees payment and an active registration account are required before applying. If your account details need updating, contact CIT.',
            ]);
        }

        if ($this->matricNumberLooksLikePhone($context['profile']['matric_no'], $context['profile']['phone_number'])) {
            return redirect()->route('student.portal')->withErrors(['application' => $this->invalidMatricNumberMessage()]);
        }

        if (! $context['eligible']) {
            return redirect()->route('student.portal')->withErrors([
                'application' => 'A current-session Registration Fees payment is required before applying. If you have paid, contact the registration office to check your record.',
            ]);
        }

        $session = $context['session'];
        if (! $this->applicationWindowIsOpen($session)) {
            return redirect()->route('student.portal')->withErrors(['application' => 'CVSAE applications are not open at this time.']);
        }

        $application = DB::transaction(function () use ($student, $context, $session): CvsaeApplication {
            Student::query()->lockForUpdate()->findOrFail($student->getKey());

            return CvsaeApplication::query()->firstOrCreate(
                ['academic_session_id' => $session->id, 'matric_no' => $student->matric_no],
                [
                    'application_reference' => 'CVSAE/'.str_replace('/', '_', $session->name).'/'.Str::upper(Str::random(8)),
                    'registration_account_id' => $student->registration_account_id,
                    'application_type' => 'nd_hnd_nce',
                    'surname' => $context['profile']['surname'],
                    'other_names' => trim($context['profile']['firstname'].' '.$context['profile']['other_names']),
                    'department' => $context['profile']['department_name'],
                    'level' => $context['profile']['level'],
                    'sex' => $context['profile']['sex'],
                    'date_of_birth' => $context['profile']['date_of_birth'],
                    'phone_number' => $context['profile']['phone_number'],
                    'email' => $context['profile']['email'],
                    'passport_filename' => $context['profile']['passport_filename'],
                    'student_programme' => 'regular',
                    'status' => 'draft',
                ],
            );
        });

        if ($application->allocated_at !== null) {
            return redirect()->route('student.portal');
        }

        $registrationPassportFilename = $context['profile']['passport_filename'];
        if ($application->passport_filename !== $registrationPassportFilename) {
            $application->update(['passport_filename' => $registrationPassportFilename]);
        }

        if ($application->department !== $context['profile']['department_name']) {
            $application->update(['department' => $context['profile']['department_name']]);
        }

        $dateOfBirth = $registrationPortal->normalizeDateOfBirth($application->date_of_birth)
            ?? $context['profile']['date_of_birth'];
        $trades = Trade::query()->where('is_active', true)->orderBy('name')->get();
        $levelOptions = $this->levelOptions(
            $registrationPortal->availableLevels(),
            $context['profile']['level'],
            $application->level,
        );
        $programme = $application->student_programme;
        $capacities = TradeCapacity::query()
            ->where('academic_session_id', $session->id)
            ->whereIn('trade_id', $trades->modelKeys())
            ->get()
            ->keyBy('trade_id');
        $availability = $trades->mapWithKeys(fn (Trade $trade): array => [
            $trade->id => [
                'capacity' => (int) ($capacities->get($trade->id)?->capacity ?? 0),
                'remaining' => $allocation->availablePlaces((int) $session->id, (int) $trade->id),
                'eligible_remaining' => $allocation->availablePlacesForProgramme((int) $session->id, (int) $trade->id, $programme),
            ],
        ]);
        $openOffer = $application->waitlistEntries()->where('status', 'offered')->first();
        $uploadedPhotoAvailable = $application->uploaded_passport_path !== null
            && Storage::disk('local')->exists($application->uploaded_passport_path);
        $portalPhotoAvailable = $registrationPortal->passportPhotoPath($registrationPassportFilename) !== null;
        $photoAvailable = $uploadedPhotoAvailable || $portalPhotoAvailable;

        return view('student.application', [
            'application' => $application,
            'session' => $session,
            'trades' => $trades,
            'levelOptions' => $levelOptions,
            'currentRegistrationLevel' => $context['profile']['level'],
            'availability' => $availability,
            'openOffer' => $openOffer,
            'photoAvailable' => $photoAvailable,
            'uploadedPhotoAvailable' => $uploadedPhotoAvailable,
            'portalPhotoAvailable' => $portalPhotoAvailable,
            'currentPhoneNumber' => $context['profile']['phone_number'],
            'dateOfBirth' => $dateOfBirth,
            'formNumber' => $this->formNumber($application, $session),
        ]);
    }

    public function submit(
        Request $request,
        RegistrationPortalService $registrationPortal,
        TradeAllocationService $allocation,
    ): RedirectResponse {
        $student = Auth::guard('student')->user();
        $context = $this->applicantContext($student, $registrationPortal);

        if ($context === null) {
            return redirect()->route('student.portal')->withErrors(['application' => 'Your current Registration Fees eligibility could not be verified. Contact CIT if you need assistance.']);
        }

        if ($this->matricNumberLooksLikePhone($context['profile']['matric_no'], $context['profile']['phone_number'])) {
            return redirect()->route('student.portal')->withErrors(['application' => $this->invalidMatricNumberMessage()]);
        }

        if (! $context['eligible']) {
            return redirect()->route('student.portal')->withErrors(['application' => 'Your current Registration Fees eligibility could not be verified. Contact CIT if you need assistance.']);
        }

        $application = CvsaeApplication::query()
            ->where('academic_session_id', $context['session']->id)
            ->where('registration_account_id', $student->registration_account_id)
            ->firstOrFail();
        $levelOptions = $this->levelOptions(
            $registrationPortal->availableLevels(),
            $context['profile']['level'],
            $application->level,
        );

        $validated = $request->validate([
            'application_type' => ['required', Rule::in(array_keys(CvsaeApplication::APPLICATION_TYPES))],
            'surname' => ['required', 'string', 'max:50'],
            'other_names' => ['required', 'string', 'max:100'],
            'level' => ['required', 'string', Rule::in(array_keys($levelOptions))],
            'sex' => ['required', 'string', 'max:20'],
            'date_of_birth' => ['required', 'date'],
            'student_programme' => ['required', Rule::in(['regular', 'evening'])],
            'first_choice_trade_id' => ['required', 'integer', Rule::exists('trades', 'id')->where('is_active', true)],
            'fallback_trade_id' => ['nullable', 'integer', Rule::exists('trades', 'id')->where('is_active', true)],
            'waitlist_trade_id' => ['nullable', 'integer', Rule::exists('trades', 'id')->where('is_active', true)],
            'carry_over_trade' => ['nullable', 'string', 'max:100', Rule::exists('trades', 'name')->where('is_active', true)],
            'passport_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048', 'dimensions:min_width=150,min_height=150,max_width=3000,max_height=3000'],
            'student_acknowledged' => ['accepted'],
        ]);

        if ($validated['fallback_trade_id'] !== null
            && (int) $validated['fallback_trade_id'] === (int) $validated['first_choice_trade_id']) {
            throw ValidationException::withMessages(['fallback_trade_id' => 'Choose a different trade as your alternative.']);
        }

        $programme = $validated['student_programme'];
        $primaryTradeHasEligibleSeats = $allocation->availablePlacesForProgramme(
            (int) $context['session']->id,
            (int) $validated['first_choice_trade_id'],
            $programme,
        ) > 0;

        if (! $primaryTradeHasEligibleSeats
            && $validated['fallback_trade_id'] === null
            && $validated['waitlist_trade_id'] === null) {
            throw ValidationException::withMessages([
                'fallback_trade_id' => 'Your selected trade has no places for your timetable. Select another available trade or choose a waitlist option.',
            ]);
        }

        if (! $primaryTradeHasEligibleSeats && $validated['fallback_trade_id'] !== null
            && $allocation->availablePlacesForProgramme((int) $context['session']->id, (int) $validated['fallback_trade_id'], $programme) < 1) {
            throw ValidationException::withMessages(['fallback_trade_id' => 'The alternative trade has no places for your timetable. Choose another available trade.']);
        }

        $data = collect($validated)->except(['student_acknowledged', 'passport_photo'])->all();
        $data['second_choice_trade_id'] = null;
        $data['carry_over_trade'] = $validated['application_type'] === 'spillover'
            ? null
            : ($validated['carry_over_trade'] ?? null);
        $data['department'] = $context['profile']['department_name'];
        $data['phone_number'] = $context['profile']['phone_number'];
        $data['email'] = $context['profile']['email'];
        $data['passport_filename'] = $context['profile']['passport_filename'];

        $uploadedPhoto = $validated['passport_photo'] ?? null;
        $newPhotoPath = null;
        $previousPhotoPath = $application->uploaded_passport_path;

        if ($uploadedPhoto !== null) {
            $newPhotoPath = $uploadedPhoto->store('passports/'.$student->getKey(), 'local');

            if ($newPhotoPath === false) {
                throw ValidationException::withMessages(['passport_photo' => 'The photo could not be saved. Please try again.']);
            }

            $data['uploaded_passport_path'] = $newPhotoPath;
        }

        try {
            $updated = $allocation->submit($application, $student, $data);
        } catch (Throwable $exception) {
            if ($newPhotoPath !== null) {
                Storage::disk('local')->delete($newPhotoPath);
            }

            throw $exception;
        }

        if ($newPhotoPath !== null && $previousPhotoPath !== null && $previousPhotoPath !== $newPhotoPath) {
            Storage::disk('local')->delete($previousPhotoPath);
        }

        return redirect()->route('student.portal')->with('success', match ($updated->status) {
            'allocated' => 'Your application was submitted and a trade/group place was allocated.',
            'waitlisted' => 'Your application was submitted. You are on the selected trade waitlist; check this portal for a seat offer.',
            default => 'Your application was submitted.',
        });
    }

    public function acceptOffer(TradeWaitlistEntry $entry, TradeAllocationService $allocation): RedirectResponse
    {
        $allocation->acceptOffer($entry, Auth::guard('student')->user());

        return redirect()->route('student.portal')->with('success', 'You accepted the seat offer. Your trade and group are now allocated.');
    }

    public function declineOffer(TradeWaitlistEntry $entry, TradeAllocationService $allocation): RedirectResponse
    {
        $allocation->declineOffer($entry, Auth::guard('student')->user());

        return redirect()->route('student.portal')->with('success', 'You declined the seat offer.');
    }

    public function correctionForm(int $application): View
    {
        $record = $this->ownedApplication($application);
        abort_if($record->allocated_at === null, 404);

        return view('student.correction-request', ['application' => $record]);
    }

    public function requestCorrection(Request $request, int $application): RedirectResponse
    {
        $record = $this->ownedApplication($application);
        abort_if($record->allocated_at === null, 404);

        $validated = $request->validate(['requested_correction' => ['required', 'string', 'min:10', 'max:2000']]);

        if ($record->correctionRequests()->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages(['requested_correction' => 'You already have a correction request awaiting review.']);
        }

        ApplicationCorrectionRequest::query()->create([
            'cvsae_application_id' => $record->id,
            'student_id' => Auth::guard('student')->id(),
            'requested_correction' => $validated['requested_correction'],
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        return redirect()->route('student.portal')->with('success', 'Your correction request was sent for staff review.');
    }

    public function printForm(int $application): View
    {
        $record = $this->ownedApplication($application)->load(['academicSession', 'allocatedTrade', 'fallbackTrade', 'tradeGroup']);
        abort_if($record->submitted_at === null, 404);

        return view('student.application-print', [
            'application' => $record,
            'formNumber' => $this->formNumber($record, $record->academicSession),
            'photoAvailable' => ($record->uploaded_passport_path !== null && Storage::disk('local')->exists($record->uploaded_passport_path))
                || app(RegistrationPortalService::class)->passportPhotoPath($record->passport_filename) !== null,
        ]);
    }

    public function passportPhoto(int $application, RegistrationPortalService $registrationPortal): BinaryFileResponse
    {
        $record = $this->ownedApplication($application);

        if ($record->uploaded_passport_path !== null && Storage::disk('local')->exists($record->uploaded_passport_path)) {
            return response()->file(Storage::disk('local')->path($record->uploaded_passport_path), ['Cache-Control' => 'private, max-age=300']);
        }

        $photoPath = $registrationPortal->passportPhotoPath($record->passport_filename);

        abort_if($photoPath === null, 404);

        return response()->file($photoPath, ['Cache-Control' => 'private, max-age=300']);
    }

    /** @return array{profile: array<string, mixed>, session: AcademicSession, eligible: bool}|null */
    private function applicantContext(Student $student, RegistrationPortalService $registrationPortal): ?array
    {
        try {
            $profile = $registrationPortal->findStudentByMatricNumber($student->matric_no);
            $sessionName = $registrationPortal->currentAcademicSession();

            if ($profile === null || $profile['account_id'] !== $student->registration_account_id || $sessionName === null) {
                return null;
            }

            $session = AcademicSession::query()->where('name', $sessionName)->where('is_active', true)->first();
            if ($session === null) {
                return null;
            }

            return [
                'profile' => $profile,
                'session' => $session,
                'eligible' => $registrationPortal->hasPaidRegistrationFees($student->registration_account_id, $sessionName),
            ];
        } catch (Throwable $exception) {
            Log::error('CVSAE application context could not be verified.', ['exception' => $exception]);

            return null;
        }
    }

    private function applicationWindowIsOpen(AcademicSession $session): bool
    {
        $now = now();

        return ($session->application_opens_at === null || $now->gte($session->application_opens_at))
            && ($session->application_closes_at === null || $now->lte($session->application_closes_at));
    }

    private function matricNumberLooksLikePhone(string $matricNumber, string $phoneNumber): bool
    {
        $matricDigits = preg_replace('/\D+/', '', $matricNumber) ?? '';
        $phoneDigits = preg_replace('/\D+/', '', $phoneNumber) ?? '';

        if (str_starts_with($phoneDigits, '234') && strlen($phoneDigits) === 13) {
            $phoneDigits = '0'.substr($phoneDigits, 3);
        }

        $matricIsPhoneFormatted = preg_match('/^[\d+().\s-]+$/', $matricNumber) === 1
            && strlen($matricDigits) >= 10
            && strlen($matricDigits) <= 15;

        return ($matricDigits !== '' && $matricDigits === $phoneDigits)
            || $matricIsPhoneFormatted;
    }

    private function invalidMatricNumberMessage(): string
    {
        return 'Your registration account has a phone number in the Matric Number field. CVSAE applications require your official matric number, for example BAM/25/001. Please contact the Registration Office or CIT to correct and verify your registration record, then sign in again.';
    }

    private function formNumber(CvsaeApplication $application, AcademicSession $session): string
    {
        $category = $application->application_type === 'spillover'
            ? 'spillover'
            : $application->applicationTypeLabel();

        return 'CVSAE/'.str_replace('/', '_', $session->name).'/'.$category;
    }

    /** @return array<string, string> */
    private function levelOptions(array $registrationLevels, ?string $registrationLevel, ?string $savedLevel = null): array
    {
        $options = $registrationLevels;

        foreach ([$registrationLevel, $savedLevel] as $level) {
            $level = trim((string) $level);
            if ($level !== '' && ! array_key_exists($level, $options)) {
                $options[$level] = $level;
            }
        }

        return $options;
    }

    private function ownedApplication(int $applicationId): CvsaeApplication
    {
        $student = Auth::guard('student')->user();

        return CvsaeApplication::query()
            ->whereKey($applicationId)
            ->where('registration_account_id', $student->registration_account_id)
            ->firstOrFail();
    }
}
