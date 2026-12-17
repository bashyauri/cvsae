@extends('layouts.student')

@section('title', 'Student Dashboard')

@section('content')
<section class="w-full max-w-3xl rounded-2xl bg-base-100 p-7 shadow-xl sm:p-10">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-primary">Student dashboard</p>
            <h1 class="mt-2 text-2xl font-bold">Welcome{{ $profile ? ', '.$profile['firstname'] : '' }}</h1>
            <p class="mt-1 text-sm text-base-content/70">Matric number: {{ auth('student')->user()->matric_no }}</p>
        </div>
        <form method="POST" action="{{ route('student.logout') }}">
            @csrf
            <button class="btn btn-outline btn-sm" type="submit">Sign out</button>
        </form>
    </div>

    @if (session('success'))
        <div role="status" class="alert alert-success mt-6 text-sm"><span>{{ session('success') }}</span></div>
    @endif
    @if (session('password_changed'))
        <div role="status" class="alert alert-success mt-6 text-sm"><span>{{ session('password_changed') }}</span></div>
    @endif
    @if ($errors->any())
        <div role="alert" class="alert alert-error mt-6 text-sm"><span>{{ $errors->first() }}</span></div>
    @endif

    <details class="mt-6 rounded-xl border border-base-300 p-5" @if ($errors->has('current_password') || $errors->has('password')) open @endif>
        <summary class="cursor-pointer font-semibold">Change password</summary>
        <p class="mt-2 text-sm text-base-content/70">You can keep using your registered phone number as your password or choose a new password here. If you lose access, contact CIT.</p>
        <form method="POST" action="{{ route('student.password.update') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
            @csrf
            <label class="form-control sm:col-span-2"><span class="label-text mb-2 font-medium">Current password</span><input class="input input-bordered w-full" name="current_password" type="password" autocomplete="current-password" required></label>
            <label class="form-control"><span class="label-text mb-2 font-medium">New password</span><input class="input input-bordered w-full" name="password" type="password" autocomplete="new-password" minlength="10" required></label>
            <label class="form-control"><span class="label-text mb-2 font-medium">Confirm new password</span><input class="input input-bordered w-full" name="password_confirmation" type="password" autocomplete="new-password" minlength="10" required></label>
            <div class="sm:col-span-2"><button class="btn btn-outline btn-sm" type="submit">Update password</button></div>
        </form>
    </details>

    <div class="mt-8 rounded-xl border border-base-300 p-5">
        <h2 class="font-semibold">CVSAE application eligibility</h2>
        @if ($eligibilityUnavailable)
            <p class="mt-2 text-sm text-warning">We could not check your payment right now. Please try again later or contact the registration office.</p>
        @elseif ($academicSession && $isEligible)
            <p class="mt-2 text-sm text-success">Your Registration Fees payment for {{ $academicSession }} is verified. You are eligible to apply.</p>
        @elseif ($academicSession)
            <p class="mt-2 text-sm text-base-content/75">A successful Registration Fees payment for {{ $academicSession }} is required before applying. If you have paid, contact the registration office to check your record.</p>
        @else
            <p class="mt-2 text-sm text-warning">There is no active academic session available for checking eligibility. Please contact the registration office.</p>
        @endif
    </div>

    @if ($application)
        <div class="mt-6 rounded-xl border border-base-300 p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-semibold">Your application</h2>
                    <p class="mt-1 text-xs text-base-content/65">Reference: {{ $application->application_reference }}</p>
                </div>
                <span class="badge badge-outline">{{ str($application->status)->replace('_', ' ')->title() }}</span>
            </div>

            @if ($application->allocated_at)
                <div class="mt-4 space-y-1 text-sm">
                    <p><span class="font-medium">Trade:</span> {{ $application->allocatedTrade?->name }}</p>
                    <p><span class="font-medium">Group:</span> {{ $application->tradeGroup?->code }} — {{ $application->tradeGroup?->day_of_week }}, {{ ucfirst($application->tradeGroup?->period ?? '') }}</p>
                </div>
                @if ($correctionRequest)
                    <div role="status" class="mt-4 rounded-lg border border-base-300 bg-base-200/60 p-4 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="font-semibold">Correction request</h3>
                            <span @class([
                                'badge',
                                'badge-warning' => $correctionRequest->status === 'pending',
                                'badge-success' => $correctionRequest->status === 'approved',
                                'badge-error' => $correctionRequest->status === 'rejected',
                            ])>{{ str($correctionRequest->status)->title() }}</span>
                        </div>
                        <p class="mt-2 whitespace-pre-line break-words">{{ $correctionRequest->requested_correction }}</p>
                        @if ($correctionRequest->status === 'pending')
                            <p class="mt-2 text-base-content/70">Your request is awaiting staff review.</p>
                        @elseif ($correctionRequest->status === 'approved')
                            <p class="mt-2 text-success">Your request was approved and the correction was applied.</p>
                        @elseif ($correctionRequest->status === 'rejected')
                            <p class="mt-2 text-error">Your request was not approved.</p>
                        @endif
                        @if ($correctionRequest->status !== 'pending' && $correctionRequest->reviewer_notes)
                            <p class="mt-2 whitespace-pre-line break-words"><span class="font-medium">Staff note:</span> {{ $correctionRequest->reviewer_notes }}</p>
                        @endif
                    </div>
                @endif
                <div class="mt-5 flex flex-wrap gap-3">
                    <a class="btn btn-outline btn-sm" href="{{ route('student.application.print', $application->id) }}">Print form</a>
                    @if (! $pendingCorrection)
                        <a class="btn btn-ghost btn-sm" href="{{ route('student.application.correction', $application->id) }}">Request a correction</a>
                    @endif
                </div>
            @elseif ($offer)
                <div class="mt-4 rounded-lg border border-secondary bg-secondary/10 p-4 text-sm">
                    <p class="font-semibold">A place is available in {{ $offer->trade->name }} — Group {{ $offer->offeredGroup?->code }}.</p>
                    <p class="mt-1">Accept the offer to confirm this trade and group, or decline it to stay in the waitlist queue.</p>
                    <div class="mt-4 flex gap-3">
                        <form method="POST" action="{{ route('student.waitlist.accept', $offer) }}">@csrf<button class="btn btn-primary btn-sm" type="submit">Accept place</button></form>
                        <form method="POST" action="{{ route('student.waitlist.decline', $offer) }}">@csrf<button class="btn btn-outline btn-sm" type="submit">Decline</button></form>
                    </div>
                </div>
            @elseif ($application->status === 'waitlisted')
                <p class="mt-4 text-sm">You joined the {{ $application->waitlistTrade?->name }} waitlist on {{ $application->waitlistEntries->firstWhere('status', 'waiting')?->waitlisted_at?->format('j M Y, g:i a') }}. A seat offer will appear here if a place opens.</p>
                @if ($isEligible)
                    <a class="btn btn-outline btn-sm mt-4" href="{{ route('student.application.edit') }}">Edit application</a>
                @endif
            @elseif ($application->status === 'waitlist_declined' && $isEligible)
                <p class="mt-4 text-sm">You declined the waitlist seat offer. You can now choose another available trade or waitlist option.</p>
                <a class="btn btn-outline btn-sm mt-4" href="{{ route('student.application.edit') }}">Edit application</a>
            @elseif ($isEligible)
                <a class="btn btn-primary btn-sm mt-4" href="{{ route('student.application.edit') }}">{{ $application->status === 'draft' ? 'Continue application' : 'Edit application' }}</a>
            @endif
        </div>
    @elseif ($isEligible)
        <div class="mt-6">
            <a class="btn btn-primary" href="{{ route('student.application.edit') }}">Start CVSAE application</a>
        </div>
    @endif

    <p class="mt-6 text-xs leading-5 text-base-content/60">For phone-number or account changes, update your details through the registration portal or contact CIT for help.</p>
</section>
@endsection
