<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\CvsaeApplication;
use App\Models\Student;
use App\Services\RegistrationPortal\RegistrationPortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class StudentAuthController extends Controller
{
    public function showLogin(): RedirectResponse|View
    {
        if (Auth::guard('student')->check()) {
            return redirect()->route('student.portal');
        }

        return view('student.login');
    }

    public function login(Request $request, RegistrationPortalService $registrationPortal): RedirectResponse
    {
        $validated = $request->validate([
            'matric_no' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'max:100'],
        ]);
        $matricNumber = mb_strtoupper(trim($validated['matric_no']));

        try {
            $profile = $registrationPortal->findStudentByMatricNumber($matricNumber);
        } catch (Throwable $exception) {
            Log::error('CVSAE student login could not reach the registration portal.', ['exception' => $exception]);

            return back()->withInput($request->only('matric_no'))->withErrors([
                'login' => 'Student records are temporarily unavailable. Please try again shortly or contact the registration office.',
            ]);
        }

        if ($profile === null || $profile['phone_number'] === '') {
            return back()->withInput($request->only('matric_no'))->withErrors([
                'login' => 'The matric number or password is incorrect, or the account needs help from CIT.',
            ]);
        }

        $student = Student::query()->where('matric_no', $profile['matric_no'])->first();

        if ($student === null) {
            if (! hash_equals($profile['phone_number'], $validated['password'])) {
                return back()->withInput($request->only('matric_no'))->withErrors([
                    'login' => 'The matric number or password is incorrect, or the account needs help from CIT.',
                ]);
            }

            $student = Student::query()->create([
                'registration_account_id' => $profile['account_id'],
                'matric_no' => $profile['matric_no'],
                'password' => Hash::make($profile['phone_number']),
                'password_is_phone_default' => true,
            ]);

            Auth::guard('student')->login($student);
        } elseif (! Auth::guard('student')->attempt([
            'matric_no' => $profile['matric_no'],
            'password' => $validated['password'],
        ])) {
            return back()->withInput($request->only('matric_no'))->withErrors([
                'login' => 'The matric number or password is incorrect, or the account needs help from CIT.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('student.portal'));
    }

    public function portal(RegistrationPortalService $registrationPortal): View
    {
        $student = Auth::guard('student')->user();

        try {
            $profile = $registrationPortal->findStudentByMatricNumber($student->matric_no);

            $academicSession = $registrationPortal->currentAcademicSession();
            $isEligible = $profile !== null
                && $profile['account_id'] === $student->registration_account_id
                && $academicSession !== null
                && $registrationPortal->hasPaidRegistrationFees($student->registration_account_id, $academicSession);
            $eligibilityUnavailable = false;
            $localSessionId = $academicSession === null
                ? null
                : AcademicSession::query()->where('name', $academicSession)->where('is_active', true)->value('id');
            $application = $localSessionId === null
                ? null
                : CvsaeApplication::query()
                    ->with(['allocatedTrade', 'tradeGroup', 'waitlistEntries.offeredGroup', 'correctionRequests'])
                    ->where('academic_session_id', $localSessionId)
                    ->where('registration_account_id', $student->registration_account_id)
                    ->first();
        } catch (Throwable $exception) {
            Log::error('CVSAE eligibility check could not reach the registration portal.', ['exception' => $exception]);
            $profile = null;
            $academicSession = null;
            $isEligible = false;
            $eligibilityUnavailable = true;
            $application = null;
        }

        $offer = $application?->waitlistEntries->firstWhere('status', 'offered');
        $correctionRequests = $application?->correctionRequests->sortByDesc('submitted_at') ?? collect();
        $correctionRequest = $correctionRequests->first();
        $pendingCorrection = $correctionRequests->contains('status', 'pending');

        return view('student.portal', [
            'profile' => $profile,
            'academicSession' => $academicSession,
            'isEligible' => $isEligible,
            'eligibilityUnavailable' => $eligibilityUnavailable,
            'application' => $application,
            'offer' => $offer,
            'correctionRequest' => $correctionRequest,
            'pendingCorrection' => $pendingCorrection,
        ]);
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password:student'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(10)],
        ], [
            'current_password.current_password' => 'Your current password is incorrect.',
            'password.confirmed' => 'The new password confirmation does not match.',
            'password.different' => 'Choose a password different from your current one.',
        ]);

        $student = Auth::guard('student')->user();
        $student->forceFill([
            'password' => Hash::make($validated['password']),
            'password_is_phone_default' => false,
            'password_changed_at' => now(),
        ])->save();

        $request->session()->regenerate();

        return redirect()->route('student.portal')->with('password_changed', 'Your password has been changed. Use your new password next time you sign in.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('student')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('student.login');
    }
}
