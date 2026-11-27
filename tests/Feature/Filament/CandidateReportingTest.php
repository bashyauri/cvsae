<?php

namespace Tests\Feature\Filament;

use App\Filament\Exports\CvsaeApplicationExporter;
use App\Filament\Pages\AdminUserGuide;
use App\Filament\Resources\CvsaeApplications\Pages\ListCvsaeApplications;
use App\Models\AcademicSession;
use App\Models\CvsaeApplication;
use App\Models\Trade;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CandidateReportingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_can_filter_candidate_report_and_exporter_contains_report_columns(): void
    {
        $session = AcademicSession::factory()->create();
        $trade = Trade::factory()->create();
        $engineering = CvsaeApplication::factory()->create([
            'academic_session_id' => $session->id,
            'department' => 'Computer Engineering',
            'first_choice_trade_id' => $trade->id,
            'submitted_at' => now()->subDay(),
        ]);
        $science = CvsaeApplication::factory()->create([
            'academic_session_id' => $session->id,
            'department' => 'Science Laboratory Technology',
            'first_choice_trade_id' => $trade->id,
            'submitted_at' => now()->subDay(),
        ]);

        $user = $this->reportingUser();

        Livewire::actingAs($user)
            ->test(ListCvsaeApplications::class)
            ->assertActionVisible('export')
            ->assertCanSeeTableRecords([$engineering, $science])
            ->filterTable('department', ['Computer Engineering'])
            ->assertCanSeeTableRecords([$engineering])
            ->assertCanNotSeeTableRecords([$science]);

        $columnNames = collect(CvsaeApplicationExporter::getColumns())
            ->map->getName()
            ->all();

        $this->assertContains('department', $columnNames);
        $this->assertContains('phone_number', $columnNames);
        $this->assertContains('allocatedTrade.name', $columnNames);
        $this->assertNotContains('passport_filename', $columnNames);
        $this->assertNotContains('password', $columnNames);
    }

    public function test_export_action_requires_dedicated_permission(): void
    {
        $user = $this->reportingUser(canExport: false);

        Livewire::actingAs($user)
            ->test(ListCvsaeApplications::class)
            ->assertActionHidden('export');
    }

    public function test_admin_guide_is_the_admin_landing_page_and_includes_reporting_help(): void
    {
        $user = $this->reportingUser();

        $this->assertTrue($user->canAccessPanel(Filament::getPanel('admin')));

        $this->actingAs($user)
            ->get(AdminUserGuide::getUrl())
            ->assertOk();

        $this->assertSame(AdminUserGuide::getUrl(), Filament::getHomeUrl());

        Livewire::actingAs($user)
            ->test(AdminUserGuide::class)
            ->assertSee('CVSAE Admin User Guide')
            ->assertSee('Diploma (DP)')
            ->assertSee('Export filtered report');
    }

    public function test_diploma_is_a_supported_application_type(): void
    {
        $application = CvsaeApplication::factory()->make(['application_type' => 'dp']);

        $this->assertSame('Diploma (DP)', $application->applicationTypeLabel());
        $this->assertArrayHasKey('dp', CvsaeApplication::APPLICATION_TYPES);
    }

    private function reportingUser(bool $canExport = true): User
    {
        $user = User::factory()->create();
        $guard = 'web';

        $user->givePermissionTo([
            Permission::findOrCreate('access_admin_panel', $guard),
            Permission::findOrCreate('ViewAny:CvsaeApplication', $guard),
        ]);

        if ($canExport) {
            $user->givePermissionTo(Permission::findOrCreate('ExportCvsaeApplications', $guard));
        }

        return $user;
    }
}
