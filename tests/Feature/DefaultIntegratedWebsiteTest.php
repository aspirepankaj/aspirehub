<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Authentication\Models\Admin;
use App\Modules\Core\Authentication\Models\Role;
use App\Modules\CRM\Clients\Livewire\AdminClientMarketingTab;
use App\Modules\CRM\Clients\Livewire\ManageClients;
use App\Modules\CRM\Clients\Models\Client;
use App\Modules\CRM\Reports\Livewire\ManageMarketingReports;
use App\Modules\CRM\Websites\Models\Website;
use App\Modules\CRM\Websites\Models\WebsiteIntegration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DefaultIntegratedWebsiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_integrations_and_marketing_tabs_default_to_website_with_connected_integration(): void
    {
        $role = Role::create(['name' => 'Administrator', 'slug' => 'admin']);
        $adminUser = User::factory()->create(['email' => 'admin@test.com']);
        Admin::create(['user_id' => $adminUser->id, 'role_id' => $role->id, 'is_active' => true]);

        $clientUser = User::factory()->create(['email' => 'client@test.com']);
        $client = Client::create([
            'user_id'      => $clientUser->id,
            'company_name' => 'Multi Site Client',
            'added_by'     => $adminUser->id,
        ]);

        // Site A appears first alphabetically and has NO integrations
        $unconfiguredSite = Website::create([
            'client_id' => $client->id,
            'site_name' => 'Alpha Empty Site',
            'url'       => 'https://alpha-empty.example.com',
            'status'    => 'active',
            'added_by'  => $adminUser->id,
        ]);

        // Site B appears later alphabetically and HAS a connected GA4 integration
        $connectedSite = Website::create([
            'client_id' => $client->id,
            'site_name' => 'Zeta Connected Site',
            'url'       => 'https://zeta-connected.example.com',
            'status'    => 'active',
            'added_by'  => $adminUser->id,
        ]);

        WebsiteIntegration::create([
            'website_id'       => $connectedSite->id,
            'integration_type' => 'ga4',
            'status'           => 'connected',
        ]);

        $component = Livewire::actingAs($adminUser)
            ->test(ManageClients::class)
            ->set('selectedClientDetailId', $client->id)
            ->set('activeTab', 'integrations')
            ->assertSet('selectedWebsiteId', $connectedSite->id)
            ->assertSeeHtml("integration-card-{$connectedSite->id}-ga4");

        // Switching to the unconfigured website hides Not Configured GA4 card and shows empty state message
        $component->set('selectedWebsiteId', $unconfiguredSite->id)
            ->assertSeeHtml("integration-card-{$unconfiguredSite->id}-ga4")
            ->assertSeeHtml('style="display: none;"')
            ->assertSee('No Integrations Connected Yet');

        Livewire::actingAs($adminUser)
            ->test(AdminClientMarketingTab::class, ['clientId' => $client->id])
            ->assertSet('selectedWebsiteId', $connectedSite->id);

        $this->assertNotEquals($unconfiguredSite->id, Website::resolveDefaultWebsiteId(collect([$unconfiguredSite, $connectedSite])));

        // Navigating to /marketing-reports?clientId=... auto-selects the active connected website
        Livewire::actingAs($adminUser)
            ->withQueryParams(['clientId' => $client->id])
            ->test(ManageMarketingReports::class)
            ->assertSet('clientId', $client->id)
            ->assertSet('websiteId', $connectedSite->id)
            ->assertSet('activeTab', 'overview');
    }
}
