<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Activity\Models\ActivityLog;
use App\Modules\Core\Authentication\Models\Admin;
use App\Modules\Core\Authentication\Models\Role;
use App\Modules\CRM\Clients\Livewire\ManageClients;
use App\Modules\CRM\Clients\Models\Client;
use App\Modules\CRM\Staff\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DualRoleImpersonationTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $dualUser;
    private Client $dualClient;
    private Staff $dualStaff;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::create(['name' => 'Administrator', 'slug' => 'admin']);
        $this->adminUser = User::factory()->create(['name' => 'Super Admin', 'email' => 'superadmin@test.com']);
        Admin::create(['user_id' => $this->adminUser->id, 'role_id' => $role->id, 'is_active' => true]);

        $this->dualUser = User::factory()->create(['name' => 'Dual Role User', 'email' => 'dual@test.com']);
        $this->dualClient = Client::create([
            'user_id'      => $this->dualUser->id,
            'company_name' => 'Dual Co',
            'status'       => 'active',
            'added_by'     => $this->adminUser->id,
        ]);
        $this->dualStaff = Staff::create([
            'user_id'  => $this->dualUser->id,
            'status'   => 'active',
            'added_by' => $this->adminUser->id,
        ]);
    }

    public function test_admin_can_impersonate_dual_role_user_into_client_portal(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->get(route('impersonate.start', ['userId' => $this->dualUser->id, 'portal' => 'client']));

        $response->assertRedirect(route('client.dashboard'));
        $this->assertAuthenticatedAs($this->dualUser);
        $this->assertSame('client', session('impersonated_portal'));

        $log = ActivityLog::where('action', 'impersonated')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('Client Portal', $log->description);
    }

    public function test_admin_can_impersonate_dual_role_user_into_staff_portal(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->get(route('impersonate.start', ['userId' => $this->dualUser->id, 'portal' => 'staff']));

        $response->assertRedirect(route('staff.dashboard'));
        $this->assertAuthenticatedAs($this->dualUser);
        $this->assertSame('staff', session('impersonated_portal'));

        $log = ActivityLog::where('action', 'impersonated')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('Staff Member', $log->description);
    }

    public function test_clients_management_passes_dual_role_flags_and_modal_renders_portal_options(): void
    {
        Livewire::actingAs($this->adminUser)
            ->test(ManageClients::class)
            ->assertSeeHtml('hasClient: true')
            ->assertSeeHtml('hasStaff: true');

        $modalView = $this->actingAs($this->adminUser)
            ->blade('<x-switch-account-modal />');

        $modalView->assertSee('Choose Portal to Access', false)
            ->assertSee('Client Portal', false)
            ->assertSee('Staff Portal', false);
    }
}
