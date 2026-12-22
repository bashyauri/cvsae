@extends('layouts.student')

@section('title', 'CVSAE Application')

@section('content')
<section class="w-full max-w-4xl rounded-2xl bg-base-100 p-6 shadow-xl sm:p-10">
    <a class="link link-primary text-sm" href="{{ route('student.portal') }}">&larr; Back to dashboard</a>
    <p class="mt-5 text-sm font-semibold uppercase tracking-[0.16em] text-primary">{{ $formNumber }}</p>
    <h1 class="mt-2 text-2xl font-bold">Student registration form</h1>
    <p class="mt-2 text-sm text-base-content/70">Your identity and payment eligibility are checked against the registration portal. Review your details, choose a trade and submit.</p>

    @if ($errors->any())
        <div role="alert" class="alert alert-error mt-6 text-sm"><span>{{ $errors->first() }}</span></div>
    @endif

    @if ($openOffer)
        <div class="alert mt-6 border border-secondary bg-secondary/10 text-sm">
            <span>You have an open offer for {{ $openOffer->trade->name }}, Group {{ $openOffer->offeredGroup?->code }}. Accept or decline it from your dashboard before editing this application.</span>
        </div>
    @else
        <form method="POST" action="{{ route('student.application.submit') }}" enctype="multipart/form-data" class="mt-8 space-y-8">
            @csrf
            <div class="grid gap-6 sm:grid-cols-2">
                <label class="form-control"><span class="label-text mb-2 font-medium">Surname</span><input class="input input-bordered w-full" name="surname" required maxlength="50" value="{{ old('surname', $application->surname) }}"></label>
                <label class="form-control"><span class="label-text mb-2 font-medium">Other names</span><input class="input input-bordered w-full" name="other_names" required maxlength="100" value="{{ old('other_names', $application->other_names) }}"></label>
                <label class="form-control"><span class="label-text mb-2 font-medium">Matric number</span><input class="input input-bordered w-full" value="{{ $application->matric_no }}" disabled></label>
                <label class="form-control"><span class="label-text mb-2 font-medium">Department</span><input class="input input-bordered w-full" value="{{ $application->department }}" disabled><span class="label-text-alt mt-1">From your registration record. Contact the Registration Office or CIT if it needs correction.</span></label>
                <label class="form-control"><span class="label-text mb-2 font-medium">Level</span><select class="select select-bordered w-full" name="level" required><option value="">Select a level</option>@foreach ($levelOptions as $value => $label)<option value="{{ $value }}" @selected((string) old('level', $application->level) === (string) $value)>{{ $label }}@if ((string) $value === (string) $currentRegistrationLevel) (current level)@endif</option>@endforeach</select><span class="label-text-alt mt-1">Preselected from your registration record; change it if needed.</span></label>
                <label class="form-control"><span class="label-text mb-2 font-medium">Sex</span><select class="select select-bordered w-full" name="sex" required><option value="">Select</option><option value="Male" @selected(old('sex', $application->sex) === 'Male')>Male</option><option value="Female" @selected(old('sex', $application->sex) === 'Female')>Female</option></select></label>
                <label class="form-control"><span class="label-text mb-2 font-medium">Date of birth</span><input class="input input-bordered w-full" name="date_of_birth" type="date" required value="{{ old('date_of_birth', $dateOfBirth) }}"></label>
                <label class="form-control"><span class="label-text mb-2 font-medium">Phone number</span><input class="input input-bordered w-full" value="{{ $currentPhoneNumber }}" disabled><span class="label-text-alt mt-1">Update this number in the registration portal or contact CIT.</span></label>
                <label class="form-control"><span class="label-text mb-2 font-medium">Application category</span><select class="select select-bordered w-full" name="application_type" id="application_type" required>@foreach(\App\Models\CvsaeApplication::APPLICATION_TYPES as $value => $label)<option value="{{ $value }}" @selected(old('application_type', $application->application_type) === $value)>{{ $label }}</option>@endforeach</select></label>
                <label class="form-control"><span class="label-text mb-2 font-medium">Regular or Evening</span><select class="select select-bordered w-full" name="student_programme" required><option value="regular" @selected(old('student_programme', $application->student_programme) === 'regular')>Regular</option><option value="evening" @selected(old('student_programme', $application->student_programme) === 'evening')>Evening</option></select><span class="label-text-alt mt-1">Regular students attend CVSAE in the evening (Groups F–J); Evening students attend in the morning (Groups A–E).</span></label>
            </div>

            <div id="carry-over-field" class="form-control {{ old('application_type', $application->application_type) === 'spillover' ? 'hidden' : '' }}">
                <span class="label-text mb-2 font-medium">Carry-over trade (if any)</span>
                <select class="select select-bordered w-full" name="carry_over_trade">
                    <option value="">No carry-over trade</option>
                    @foreach ($trades as $trade)
                        <option value="{{ $trade->name }}" @selected(old('carry_over_trade', $application->carry_over_trade) === $trade->name)>{{ $trade->name }}</option>
                    @endforeach
                </select>
                <span class="label-text-alt mt-1">This field applies to ND/HND/NCE and Diploma (DP) only.</span>
            </div>

            <div class="rounded-xl border border-base-300 p-5">
                <h2 class="font-semibold">Select a trade</h2>
                <p class="mt-1 text-sm text-base-content/70">Choose the trade you want first. The counts show total places left and places that match your timetable. Total places are shared across application categories.</p>
                <ol class="mt-3 list-decimal space-y-1 pl-5 text-sm text-base-content/70">
                    <li>If your first-choice trade has a place for your timetable, it will be assigned to you.</li>
                    <li>If it has no place for your timetable, your alternative trade will be considered next.</li>
                    <li>Choose a waitlist trade only if neither can place you. If a place opens later, an offer appears on your dashboard for you to accept or decline.</li>
                </ol>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <label class="form-control"><span class="label-text mb-2 font-medium">First-choice trade</span><select id="first-choice-trade" class="select select-bordered w-full" name="first_choice_trade_id" required><option value="">Select your preferred trade</option>@foreach ($trades as $trade)@php($tradeAvailability = $availability->get($trade->id))<option value="{{ $trade->id }}" data-eligible-remaining="{{ $tradeAvailability['eligible_remaining'] }}" @selected((string) old('first_choice_trade_id', $application->first_choice_trade_id) === (string) $trade->id)>{{ $trade->name }} — {{ $tradeAvailability['remaining'] }} of {{ $tradeAvailability['capacity'] }} total places left ({{ $tradeAvailability['eligible_remaining'] }} for your timetable)</option>@endforeach</select></label>
                    <label id="fallback-trade-field" class="form-control"><span class="label-text mb-2 font-medium">Alternative trade (optional)</span><select id="fallback-trade" class="select select-bordered w-full" name="fallback_trade_id"><option value="">No alternative trade</option>@foreach ($trades as $trade)@php($tradeAvailability = $availability->get($trade->id))<option value="{{ $trade->id }}" data-eligible-remaining="{{ $tradeAvailability['eligible_remaining'] }}" @disabled($tradeAvailability['eligible_remaining'] < 1) @selected((string) old('fallback_trade_id', $application->fallback_trade_id) === (string) $trade->id)>{{ $trade->name }} — {{ $tradeAvailability['eligible_remaining'] }} places for your timetable</option>@endforeach</select><span class="label-text-alt mt-1">This is your backup choice. It is used only if your first-choice trade has no place for your timetable.</span></label>
                    <label class="form-control"><span class="label-text mb-2 font-medium">Waitlist trade (optional)</span><select class="select select-bordered w-full" name="waitlist_trade_id"><option value="">Do not join a waitlist</option>@foreach ($trades as $trade)<option value="{{ $trade->id }}" @selected((string) old('waitlist_trade_id', $application->waitlist_trade_id) === (string) $trade->id)>{{ $trade->name }}</option>@endforeach</select><span class="label-text-alt mt-1">This is a queue, not a second choice. It is used only if your first choice and alternative have no place for your timetable.</span></label>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-5 rounded-xl bg-base-200 p-5">
                @if ($photoAvailable)
                    <img src="{{ route('student.application.passport', $application->id) }}" alt="Your registration portal passport photograph" class="h-24 w-20 rounded-lg border border-base-300 bg-white object-cover">
                    <div class="max-w-xl text-sm">
                        <p>{{ $uploadedPhotoAvailable ? 'Your uploaded passport photograph will be used on the form.' : 'Your existing registration portal passport photograph will be used on the form.' }}</p>
                        @if ($uploadedPhotoAvailable)
                            <label class="form-control mt-3"><span class="label-text mb-2 font-medium">Replace uploaded photo (optional)</span><input class="file-input file-input-bordered w-full" type="file" name="passport_photo" accept="image/jpeg,image/png"><span class="label-text-alt mt-1">JPG or PNG, up to 2 MB.</span></label>
                        @endif
                    </div>
                @else
                    <div class="flex h-24 w-20 items-center justify-center rounded-lg border border-dashed border-base-300 bg-white text-xs text-base-content/50">No photo</div>
                    <div class="max-w-xl text-sm">
                        <p>No usable passport photo was found in your registration account. Upload one here, or contact CIT for help.</p>
                        <label class="form-control mt-3"><span class="label-text mb-2 font-medium">Upload passport photograph (optional)</span><input class="file-input file-input-bordered w-full" type="file" name="passport_photo" accept="image/jpeg,image/png"><span class="label-text-alt mt-1">Use a clear JPG or PNG image, at least 150 × 150 pixels and no larger than 2 MB.</span></label>
                    </div>
                @endif
            </div>

            <label class="flex items-start gap-3 rounded-xl border border-base-300 p-4 text-sm"><input type="checkbox" name="student_acknowledged" value="1" required class="checkbox checkbox-primary mt-0.5"><span>I confirm that the information above is correct and acknowledge this application electronically. My acknowledgement and submission time will be recorded.</span></label>
            <div class="flex flex-wrap gap-3"><button class="btn btn-primary" type="submit">Submit application</button><a class="btn btn-ghost" href="{{ route('student.portal') }}">Save nothing and return</a></div>
        </form>
        <script>
            document.getElementById('application_type').addEventListener('change', function () {
                document.getElementById('carry-over-field').classList.toggle('hidden', this.value === 'spillover');
            });

            const primaryTrade = document.getElementById('first-choice-trade');
            const alternateTrade = document.getElementById('fallback-trade');
            const waitlistTrade = document.querySelector('[name="waitlist_trade_id"]');

            function updateAlternateTradeField() {
                const selectedOption = primaryTrade.selectedOptions[0];
                const hasNoEligiblePlaces = selectedOption?.value && Number(selectedOption.dataset.eligibleRemaining) < 1;
                alternateTrade.required = Boolean(hasNoEligiblePlaces) && !waitlistTrade.value;

                for (const option of alternateTrade.options) {
                    if (!option.value) {
                        continue;
                    }

                    option.hidden = option.value === primaryTrade.value;
                }

                if (alternateTrade.value === primaryTrade.value) {
                    alternateTrade.value = '';
                }
            }

            primaryTrade.addEventListener('change', updateAlternateTradeField);
            waitlistTrade.addEventListener('change', updateAlternateTradeField);
            updateAlternateTradeField();
        </script>
    @endif
</section>
@endsection
