<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Student Portal') | CVSAE</title>
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-base-200 text-base-content antialiased">
    <header class="border-b-4 border-secondary bg-base-100">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-4 px-5 py-4">
            <img src="{{ asset('images/wufpb-logo.png') }}" alt="Waziri Umaru Federal Polytechnic logo" class="h-16 w-auto object-contain">
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold uppercase tracking-[0.14em] text-primary">Waziri Umaru Federal Polytechnic</p>
                <p class="text-sm text-base-content/70">Centre for Vocational Skills Acquisition and Entrepreneurship (CVSAE)</p>
            </div>
            <a class="btn btn-outline btn-sm ml-auto" href="{{ route('student.guide.download') }}">Download applicant guide (PDF)</a>
        </div>
    </header>
    <main class="mx-auto flex min-h-[calc(100vh-81px)] w-full max-w-6xl items-center justify-center px-5 py-12">
        @yield('content')
    </main>
</body>
</html>
