<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Activity\Models\ActivityLog;
use App\Modules\Core\Authentication\Models\Admin;
use App\Modules\Core\Authentication\Models\Role;
use App\Modules\CRM\Clients\Livewire\ManageClients;
use App\Modules\CRM\Clients\Models\Client;
use App\Modules\CRM\Clients\Models\Plan;
use App\Modules\CRM\ClickUp\Models\ClickUpFolder;
use App\Modules\CRM\ClickUp\Models\ClickUpSpace;
use App\Modules\CRM\Documents\Models\Document;
use App\Modules\CRM\Maintenance\Models\MaintenanceReport;
use App\Modules\CRM\Websites\Models\ServiceType;
use App\Modules\CRM\Websites\Models\Website;
use App\Modules\CRM\Websites\Models\WebsiteIntegration;
use App\Modules\Support\Models\SupportTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClientWebsitePermanentDeleteTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private Client $client;
    private Website $website;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::create(['name' => 'Administrator', 'slug' => 'admin']);
        $this->adminUser = User::factory()->create(['name' => 'Admin User', 'email' => 'admin@test.com']);
        Admin::create(['user_id' => $this->adminUser->id, 'role_id' => $role->id, 'is_active' => true]);

        $clientUser = User::factory()->create(['name' => 'Test Client', 'email' => 'client@test.com']);
        $this->client = Client::create([
            'user_id'      => $clientUser->id,
            'company_name' => 'Acme Co',
            'added_by'     => $this->adminUser->id,
        ]);

        $this->website = Website::create([
            'client_id' => $this->client->id,
            'site_name' => 'Acme Main Site',
            'url'       => 'https://acme.example.com',
            'status'    => 'active',
            'added_by'  => $this->adminUser->id,
        ]);

        WebsiteIntegration::create([
            'website_id'       => $this->website->id,
            'integration_type' => 'ga4',
            'status'           => 'connected',
            'api_credentials'  => ['property_id' => '123456789'],
        ]);

        WebsiteIntegration::create([
            'website_id'       => $this->website->id,
            'integration_type' => 'facebook',
            'status'           => 'disconnected',
            'use_test_data'    => true,
        ]);

        MaintenanceReport::create([
            'client_id'         => $this->client->id,
            'website_id'        => $this->website->id,
            'developer_id'      => $this->adminUser->id,
            'maintenance_month' => 'December 2026',
            'maintenance_date'  => '2026-12-01',
            'status'            => 'completed',
            'health_score'      => 95,
        ]);

        SupportTicket::create([
            'ticket_number'      => 'TKT-1001',
            'client_id'          => $this->client->id,
            'website_id'         => $this->website->id,
            'subject'            => 'SSL Renewal Check',
            'category'           => 'technical',
            'priority'           => 'medium',
            'status'             => 'open',
            'created_by_user_id' => $this->adminUser->id,
        ]);

        Document::create([
            'client_id'     => $this->client->id,
            'website_id'    => $this->website->id,
            'title'         => 'SEO Audit Link',
            'resource_type' => 'link',
            'url'           => 'https://docs.example.com/audit',
            'file_path'     => '',
            'file_name'     => 'SEO Audit Link',
            'file_type'     => 'link',
            'file_size'     => 0,
            'added_by'      => $this->adminUser->id,
        ]);

        ClickUpSpace::create(['id' => 'sp-1', 'name' => 'Client Workspaces']);
        ClickUpFolder::create([
            'id'               => 'fld-1',
            'clickup_space_id' => 'sp-1',
            'name'             => 'Acme Sprint',
            'task_count'       => 4,
            'client_id'        => $this->client->id,
            'website_id'       => $this->website->id,
        ]);

        $serviceType = ServiceType::first();
        if ($serviceType) {
            $this->website->serviceTypes()->attach($serviceType->id);
        }

        $plan = Plan::create(['name' => 'Growth Care', 'price' => 499, 'status' => 'active']);
        $this->website->plans()->attach($plan->id);
    }

    public function test_websites_tab_preloads_relation_summaries_with_client_side_wizard_and_enforces_server_checks(): void
    {
        $siteCode = 'ADSWS-' . $this->website->id;

        $component = Livewire::actingAs($this->adminUser)
            ->test(ManageClients::class)
            ->set('selectedClientDetailId', $this->client->id)
            ->set('activeTab', 'websites');

        $summaries = $component->viewData('websiteDeleteSummaries');
        $this->assertArrayHasKey($this->website->id, $summaries);

        $summary = $summaries[$this->website->id];
        $this->assertSame($siteCode, $summary['code']);
        $this->assertSame(2, $summary['integrations']['count']);
        $this->assertSame(1, $summary['maintenance_reports']['count']);
        $this->assertSame(1, $summary['support_tickets']['count']);
        $this->assertSame(1, $summary['documents']['count']);
        $this->assertSame(1, $summary['clickup_folders']['count']);

        // Rendered HTML contains dynamic site ID dispatch, Alpine wizard, and paste prevention
        $component->assertSee($siteCode)
            ->assertSeeHtml("open-website-delete-modal', { id: {$this->website->id} }")
            ->assertSeeHtml('onpaste="return false;"');

        // Reject when unacknowledged or wrong keyword/site code
        $component->call('confirmDeleteWebsite', $this->website->id, [], false, 'DELETE', $siteCode)
            ->assertNotDispatched('close-website-delete-modal');

        $component->call('confirmDeleteWebsite', $this->website->id, [], true, 'delete', $siteCode)
            ->assertNotDispatched('close-website-delete-modal');

        $component->call('confirmDeleteWebsite', $this->website->id, [], true, 'DELETE', 'ADSWS-99999')
            ->assertNotDispatched('close-website-delete-modal');

        $this->assertDatabaseHas('adspv_websites', ['id' => $this->website->id]);
    }

    public function test_permanent_delete_preserves_unchecked_relations_and_records_activity_log(): void
    {
        $siteCode = 'ADSWS-' . $this->website->id;

        Livewire::actingAs($this->adminUser)
            ->test(ManageClients::class)
            ->set('selectedClientDetailId', $this->client->id)
            ->set('activeTab', 'websites')
            ->call('confirmDeleteWebsite', $this->website->id, [
                'deleteMaintenanceReports' => false,
                'deleteSupportTickets'     => false,
                'deleteDocuments'          => false,
                'deleteClickUpFolders'     => false,
            ], true, 'DELETE', $siteCode)
            ->assertDispatched('close-website-delete-modal');

        // Website and integrations deleted
        $this->assertDatabaseMissing('adspv_websites', ['id' => $this->website->id]);
        $this->assertDatabaseCount('adspv_website_integrations', 0);

        // Unchecked relations preserved with website_id = NULL
        $this->assertDatabaseHas('adspv_maintenance_reports', [
            'client_id'  => $this->client->id,
            'website_id' => null,
        ]);
        $this->assertDatabaseHas('adspv_support_tickets', [
            'client_id'  => $this->client->id,
            'website_id' => null,
        ]);
        $this->assertDatabaseHas('adspv_documents', [
            'client_id'  => $this->client->id,
            'website_id' => null,
        ]);
        $this->assertDatabaseHas('adspv_clickup_folders', [
            'id'         => 'fld-1',
            'client_id'  => $this->client->id,
            'website_id' => null,
        ]);

        // Master plan still exists
        $this->assertDatabaseHas('adspv_plans', ['name' => 'Growth Care']);

        // Activity log recorded on client
        $log = ActivityLog::where('loggable_type', Client::class)
            ->where('loggable_id', $this->client->id)
            ->where('action', 'deleted')
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertStringContainsString($siteCode, $log->description);
        $this->assertStringContainsString('Acme Main Site', $log->description);
        $this->assertEquals($siteCode, $log->meta['website_code'] ?? null);
        $this->assertEquals(1, $log->meta['preserved_relations']['maintenance_reports'] ?? null);
    }

    public function test_permanent_delete_removes_checked_relations_and_logs_deletion(): void
    {
        $siteCode = 'ADSWS-' . $this->website->id;

        Livewire::actingAs($this->adminUser)
            ->test(ManageClients::class)
            ->set('selectedClientDetailId', $this->client->id)
            ->set('activeTab', 'websites')
            ->call('confirmDeleteWebsite', $this->website->id, [
                'deleteMaintenanceReports' => true,
                'deleteSupportTickets'     => true,
                'deleteDocuments'          => true,
                'deleteClickUpFolders'     => true,
            ], true, 'DELETE', $siteCode)
            ->assertDispatched('close-website-delete-modal');

        $this->assertDatabaseMissing('adspv_websites', ['id' => $this->website->id]);
        $this->assertDatabaseCount('adspv_website_integrations', 0);
        $this->assertDatabaseCount('adspv_maintenance_reports', 0);
        $this->assertDatabaseCount('adspv_support_tickets', 0);
        $this->assertDatabaseCount('adspv_documents', 0);
        $this->assertDatabaseCount('adspv_clickup_folders', 0);

        $log = ActivityLog::where('loggable_type', Client::class)
            ->where('loggable_id', $this->client->id)
            ->where('action', 'deleted')
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertEquals(1, $log->meta['deleted_relations']['maintenance_reports'] ?? null);
        $this->assertEquals(1, $log->meta['deleted_relations']['support_tickets'] ?? null);
    }

    public function test_cannot_delete_website_owned_by_another_client(): void
    {
        $otherUser = User::factory()->create(['email' => 'other@test.com']);
        $otherClient = Client::create([
            'user_id'      => $otherUser->id,
            'company_name' => 'Other Co',
            'added_by'     => $this->adminUser->id,
        ]);

        Livewire::actingAs($this->adminUser)
            ->test(ManageClients::class)
            ->set('selectedClientDetailId', $otherClient->id)
            ->set('activeTab', 'websites')
            ->call('confirmDeleteWebsite', $this->website->id, [], true, 'DELETE', 'ADSWS-' . $this->website->id);

        $this->assertDatabaseHas('adspv_websites', ['id' => $this->website->id]);
    }
}
