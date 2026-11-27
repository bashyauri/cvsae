@extends('layouts.student')

@section('title', 'Request a Correction')

@section('content')
<section class="w-full max-w-2xl rounded-2xl bg-base-100 p-7 shadow-xl sm:p-10">
    <a class="link link-primary text-sm" href="{{ route('student.portal') }}">&larr; Back to dashboard</a>
    <h1 class="mt-5 text-2xl font-bold">Request an application correction</h1>
    <p class="mt-2 text-sm text-base-content/70">Your application has been allocated. Explain what needs correcting; an authorized staff member will review your request.</p>
    <p class="mt-4 text-xs text-base-content/60">Reference: {{ $application->application_reference }}</p>
    @if ($errors->any())<div role="alert" class="alert alert-error mt-5 text-sm"><span>{{ $errors->first() }}</span></div>@endif
    <form method="POST" action="{{ route('student.application.correction.submit', $application->id) }}" class="mt-6 space-y-5">
        @csrf
        <label class="form-control"><span class="label-text mb-2 font-medium">What needs correcting?</span><textarea class="textarea textarea-bordered min-h-36" name="requested_correction" minlength="10" maxlength="2000" required>{{ old('requested_correction') }}</textarea></label>
        <button class="btn btn-primary" type="submit">Send correction request</button>
    </form>
</section>
@endsection
