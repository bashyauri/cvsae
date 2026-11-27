<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $formNumber }} | CVSAE</title>
    @vite('resources/css/app.css')
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        @media print {
            body { background: white !important; padding: 0 !important; color: #111 !important; font-size: 10pt; }
            .print-hidden { display: none !important; }
            .print-sheet { max-width: none !important; padding: 0 !important; border: 0 !important; box-shadow: none !important; }
            .print-section { break-inside: avoid; }
        }
        .field-value { min-height: 1.5rem; border-bottom: 1px dotted #555; padding: .1rem .35rem; }
    </style>
</head>
<body class="bg-base-200 p-4 text-base-content sm:p-8">
    <main class="print-sheet mx-auto max-w-4xl rounded-xl border border-base-300 bg-white p-8 shadow sm:p-12">
        <div class="print-hidden mb-6 flex justify-between">
            <a class="link link-primary" href="{{ route('student.portal') }}">&larr; Dashboard</a>
            <button class="btn btn-primary btn-sm" onclick="window.print()">Print form</button>
        </div>

        <header class="flex items-center justify-center gap-5 border-b-2 border-black pb-4 text-center">
            <img src="{{ asset('images/wufpb-logo.png') }}" alt="Waziri Umaru Federal Polytechnic logo" class="h-24 w-auto object-contain">
            <div>
                <p class="font-bold uppercase">Waziri Umaru Federal Polytechnic</p>
                <p class="mt-1 text-sm font-semibold uppercase">Centre for Vocational Skills Acquisition and Entrepreneurship (CVSAE)</p>
                <p class="mt-1 text-sm">Office of the Rector &bull; Birnin Kebbi</p>
                <h1 class="mt-3 text-lg font-bold uppercase">Student Registration Form</h1>
                <p class="text-sm font-semibold">{{ $formNumber }}</p>
            </div>
            <div class="flex h-28 w-24 shrink-0 items-center justify-center border border-black text-xs">
                @if ($photoAvailable)
                    <img src="{{ route('student.application.passport', $application->id) }}" alt="Student passport photograph" class="h-full w-full object-cover">
                @else
                    Passport photograph
                @endif
            </div>
        </header>

        <section class="print-section mt-5">
            <h2 class="mb-3 border-b border-black pb-1 text-sm font-bold uppercase">Student information</h2>
            <div class="grid grid-cols-2 gap-x-8 gap-y-3 text-sm">
                <div><span class="font-semibold">Surname</span><div class="field-value">{{ $application->surname }}</div></div>
                <div><span class="font-semibold">Other names</span><div class="field-value">{{ $application->other_names }}</div></div>
                <div><span class="font-semibold">Matric No.</span><div class="field-value">{{ $application->matric_no }}</div></div>
                <div><span class="font-semibold">Department</span><div class="field-value">{{ $application->department }}</div></div>
                <div><span class="font-semibold">Level</span><div class="field-value">{{ $application->level }}</div></div>
                <div><span class="font-semibold">Sex</span><div class="field-value">{{ $application->sex }}</div></div>
                <div><span class="font-semibold">Date of birth</span><div class="field-value">{{ $application->date_of_birth }}</div></div>
                <div><span class="font-semibold">Telephone number(s)</span><div class="field-value">{{ $application->phone_number }}</div></div>
                <div><span class="font-semibold">Programme (Regular or Evening)</span><div class="field-value">{{ ucfirst($application->student_programme) }}</div></div>
                <div><span class="font-semibold">Application type</span><div class="field-value">{{ $application->applicationTypeLabel() }}</div></div>
                <div><span class="font-semibold">1st choice trade</span><div class="field-value">{{ $application->firstChoiceTrade?->name }}</div></div>
                <div><span class="font-semibold">Carry-over trade (if any)</span><div class="field-value">{{ $application->carry_over_trade }}</div></div>
            </div>
            <p class="mt-3 text-xs"><span class="font-semibold">Available trades:</span> Fish farming, Bakery, Water production, Tailoring, Computer repairs, Hair dressing, Barbing and Cosmetics.</p>
        </section>

        <section class="print-section mt-5">
            <h2 class="mb-3 border-b border-black pb-1 text-sm font-bold uppercase">Student declaration</h2>
            <p class="text-sm">I confirm that the information provided above is correct. My online acknowledgement was recorded on {{ $application->student_acknowledged_at?->format('j F Y, g:i a') }}.</p>
            <div class="mt-8 grid grid-cols-2 gap-10 text-sm">
                <div class="border-t border-black pt-1">Student signature and date</div>
                <div class="border-t border-black pt-1">Departmental Coordinator's name, signature and date</div>
            </div>
        </section>

        <section class="print-section mt-7 border-2 border-black p-4">
            <h2 class="mb-3 text-sm font-bold uppercase">For office use</h2>
            <div class="grid grid-cols-2 gap-x-8 gap-y-3 text-sm">
                <div><span class="font-semibold">Trade allocated</span><div class="field-value">{{ $application->allocatedTrade?->name }}</div></div>
                <div><span class="font-semibold">Group allocated</span><div class="field-value">{{ $application->tradeGroup?->code }}{{ $application->tradeGroup ? ' - '.$application->tradeGroup->day_of_week.', '.ucfirst($application->tradeGroup->period) : '' }}</div></div>
                <div class="mt-6 border-t border-black pt-1">Officer's signature and date</div>
                <div class="mt-6 border-t border-black pt-1">Official stamp</div>
            </div>
        </section>
        <footer class="mt-4 text-right text-xs">Application reference: {{ $application->application_reference }}</footer>
    </main>
</body>
</html>
