<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section heading="Welcome to the CVSAE administration portal">
            <div class="prose prose-sm max-w-none dark:prose-invert">
                <p>
                    Use this portal to manage CVSAE applications, verify candidate details,
                    allocate trades and timetable groups, control capacity, and produce reports.
                    Only perform actions allowed by your assigned role.
                </p>
            </div>
        </x-filament::section>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-filament::section heading="Before reviewing applications">
                <ol class="list-decimal space-y-2 pl-5 text-sm">
                    <li>Open <strong>Academic Sessions</strong> and confirm the correct session is active.</li>
                    <li>Confirm that application dates and trade/group capacities are ready.</li>
                    <li>Do not expose or copy candidates' personal information outside an approved report.</li>
                    <li>Check your role permissions if a screen or action is not available.</li>
                </ol>
            </x-filament::section>

            <x-filament::section heading="Reviewing a candidate">
                <ol class="list-decimal space-y-2 pl-5 text-sm">
                    <li>Open <strong>CVSAE Applications</strong> and search by reference, matric number, or name.</li>
                    <li>Check application type: ND/HND/NCE, Ordinary Diploma (DP), or Spillover.</li>
                    <li>Review the candidate's department, programme, fee status, selected trade, and photo.</li>
                    <li>Use the <strong>Group assignment</strong> column to see whether the candidate has a group, is waitlisted, has an offer pending, or needs assignment.</li>
                    <li>Record coordinator verification only after checking the candidate's details.</li>
                    <li>Allocate a compatible trade and group, including a reason for staff allocation or reassignment.</li>
                </ol>
            </x-filament::section>

            <x-filament::section heading="Find and group unassigned candidates">
                <ol class="list-decimal space-y-2 pl-5 text-sm">
                    <li>In <strong>CVSAE Applications</strong>, filter by department, academic session, and programme.</li>
                    <li>Set <strong>Group assignment</strong> to <strong>No group assigned</strong>. The table shows the matching candidates.</li>
                    <li>Select candidates from one session and one programme, then choose <strong>Assign selected to one group</strong>.</li>
                    <li>Choose the destination trade and group, enter a reason, and confirm. The group must have enough places for everyone selected.</li>
                </ol>
                <p class="mt-3 text-sm">Regular candidates attend evening groups F-J. Evening candidates attend morning groups A-E. If a department has both programmes, assign them in separate batches.</p>
            </x-filament::section>

            <x-filament::section heading="Creating a candidate report">
                <ol class="list-decimal space-y-2 pl-5 text-sm">
                    <li>Open <strong>CVSAE Applications</strong>.</li>
                    <li>Use one or more filters: department, academic session, application type, selected or allocated trade, group, programme, level, sex, status, and submission date.</li>
                    <li>To report on several departments, select all required departments in the Department filter.</li>
                    <li>Click <strong>Export filtered report</strong>. The export follows the current filters and search.</li>
                    <li>Select only the columns needed for the report before starting the export.</li>
                    <li>Wait for Filament's completion notification, then download the generated file.</li>
                </ol>
                <p class="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-100">
                    Exports can contain private contact and application data, but never include passport files or passwords.
                    Store and share each report only through an approved institutional process.
                </p>
            </x-filament::section>

            <x-filament::section heading="Capacity and timetable rules">
                <ul class="list-disc space-y-2 pl-5 text-sm">
                    <li>The trade capacity is the total seats across its ten groups. The Trade Capacities list also shows places left for Regular and Evening timetables.</li>
                    <li>When changing a trade's total capacity, review the group distribution preview before saving. Existing group sizes stay as they are when the total is unchanged.</li>
                    <li>Use <strong>Redistribute groups evenly</strong> only when you want to spread the current total across A-J again. Existing allocations and active offers are preserved.</li>
                    <li>Admins can also adjust one group's capacity under <strong>Trade Groups</strong>, as long as the total group seats do not exceed the trade capacity.</li>
                    <li>Do not reduce capacity below the number of existing allocations.</li>
                    <li>Regular students use eligible evening groups F-J; Evening students use morning groups A-E.</li>
                    <li>Manual allocation must use an eligible group and must record an audit reason.</li>
                    <li>A capacity or allocation change must never silently remove an existing candidate allocation.</li>
                </ul>
            </x-filament::section>

            <x-filament::section heading="Corrections and password assistance">
                <ol class="list-decimal space-y-2 pl-5 text-sm">
                    <li>Review correction requests before changing a submitted application.</li>
                    <li>Verify a student's identity before any staff-assisted password reset.</li>
                    <li>Record the reason for a password reset. Never ask for, reveal, or display the existing password.</li>
                    <li>Refer unsupported institutional-record changes to CIT.</li>
                </ol>
            </x-filament::section>

            <x-filament::section heading="Roles and data protection">
                <ul class="list-disc space-y-2 pl-5 text-sm">
                    <li>Assign permissions to roles and roles to staff users.</li>
                    <li>Only staff with <strong>ExportCvsaeApplications</strong> permission can export candidate reports.</li>
                    <li>Protect the super-administrator role and limit personal-data access to authorised staff.</li>
                    <li>Log out when using a shared computer and report any unauthorised access to CIT.</li>
                </ul>
            </x-filament::section>
        </div>

        <x-filament::section heading="Quick links">
            <div class="flex flex-wrap gap-3">
                <x-filament::button :href="\App\Filament\Resources\CvsaeApplications\CvsaeApplicationResource::getUrl('index')" tag="a">
                    Open CVSAE Applications
                </x-filament::button>
                <x-filament::button color="gray" :href="\App\Filament\Resources\AcademicSessions\AcademicSessionResource::getUrl('index')" tag="a">
                    Academic Sessions
                </x-filament::button>
                <x-filament::button color="gray" :href="\App\Filament\Resources\TradeCapacities\TradeCapacityResource::getUrl('index')" tag="a">
                    Trade Capacities
                </x-filament::button>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
