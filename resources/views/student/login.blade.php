@extends('layouts.student')

@section('title', 'Student Login')

@section('content')
<div class="grid w-full max-w-4xl overflow-hidden rounded-2xl bg-base-100 shadow-xl md:grid-cols-2">
    <section class="hidden flex-col justify-between bg-primary p-10 text-primary-content md:flex">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.18em]">Student portal</p>
            <h1 class="mt-5 text-3xl font-bold leading-tight">Build practical skills for your future.</h1>
            <p class="mt-4 text-primary-content/80">Sign in to check your CVSAE application eligibility and access your student portal.</p>
        </div>
        <p class="text-sm text-primary-content/70">Birnin Kebbi</p>
    </section>

    <section class="p-7 sm:p-10">
        <p class="text-sm font-semibold uppercase tracking-[0.16em] text-primary md:hidden">CVSAE Student Portal</p>
        <h2 class="text-2xl font-bold">Student login</h2>
        <p class="mt-2 text-sm text-base-content/70">Use your matric number and registration phone number.</p>

        @if ($errors->any())
            <div role="alert" class="alert alert-error mt-6 text-sm">
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('student.login.submit') }}" class="mt-7 space-y-5">
            @csrf
            <label class="form-control w-full">
                <span class="label-text mb-2 font-medium">Matric number</span>
                <input name="matric_no" value="{{ old('matric_no') }}" type="text" autocomplete="username" required autofocus maxlength="20" class="input input-bordered w-full" placeholder="Enter your matric number">
            </label>
            <label class="form-control w-full">
                <span class="label-text mb-2 font-medium">Password</span>
                <input name="password" type="password" autocomplete="current-password" required maxlength="100" class="input input-bordered w-full" placeholder="Enter your password">
            </label>
            <p class="text-xs leading-5 text-base-content/65">For your first login, use the phone number on your student registration account. Phone numbers are treated as text, including their leading zero.</p>
            <button type="submit" class="btn btn-primary w-full">Sign in</button>
        </form>

        <p class="mt-6 text-xs leading-5 text-base-content/60">If your phone number has changed or you cannot sign in, contact CIT to update or verify your account.</p>
    </section>
</div>
@endsection
