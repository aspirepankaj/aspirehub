<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Authentication\Models\Admin;
use App\Modules\Core\Authentication\Models\Role;
use App\Modules\CRM\Clients\Livewire\ManageClients;
use App\Modules\CRM\Clients\Models\Client;
use App\Modules\CRM\LocalGrid\Livewire\LocalGridManager;
use App\Modules\CRM\LocalGrid\Models\LocalGridConfig;
use App\Modules\CRM\LocalGrid\Models\LocalGridRun;
use App\Modules\CRM\Staff\Livewire\Portal\StaffClients;
use App\Modules\CRM\Staff\Models\Staff;
use App\Modules\CRM\Websites\Models\Website;
use App\Modules\CRM\Websites\Models\WebsiteIntegration;
use App\Services\LocalGrid\DataForSeoClient;
use App\Services\LocalGrid\LocalGridScannerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class LocalGridIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function createWebsiteFixture(): array
    {
        $role = Role::create(['name' => 'Administrator', 'slug' => 'admin']);
        $admin = User::factory()->create();
        Admin::create(['user_id' => $admin->id, 'role_id' => $role->id, 'is_active' => true]);

        $clientUser = User::factory()->create();
        $client = Client::create([
            'user_id' => $clientUser->id,
            'company_name' => 'Aspire Autism Center',
            'status' => 'active',
            'added_by' => $admin->id,
        ]);
        $website = Website::create([
            'client_id' => $client->id,
            'site_name' => 'Aspire Autism',
            'url' => 'https://aspireautism.example.com',
            'status' => 'active',
        ]);

        return [$admin, $client, $website];
    }

    public function test_admin_can_save_per_website_local_grid_credentials_encrypted(): void
    {
        [$admin, $client, $website] = $this->createWebsiteFixture();

        Livewire::actingAs($admin)
            ->test(ManageClients::class, ['id' => $client->id])
            ->set('selectedWebsiteId', $website->id)
            ->call('openConfigModal', 'local_grid')
            ->set('dfsLogin', 'client1@dfs.example')
            ->set('dfsPassword', 'super-secret-pass')
            ->set('gmapsKey', 'AIzaTestKey123')
            ->call('saveCredentials')
            ->assertHasNoErrors();

        $integration = WebsiteIntegration::where('website_id', $website->id)
            ->where('integration_type', 'local_grid')
            ->first();

        $this->assertNotNull($integration);
        $this->assertSame('connected', $integration->status);
        $this->assertSame('client1@dfs.example', $integration->api_credentials['dfs_login'] ?? null);
        $this->assertSame('super-secret-pass', $integration->api_credentials['dfs_password'] ?? null);
        $this->assertSame('AIzaTestKey123', $integration->api_credentials['gmaps_key'] ?? null);
    }

    public function test_staff_can_save_per_website_local_grid_credentials(): void
    {
        [$admin, $client, $website] = $this->createWebsiteFixture();
        $staffUser = User::factory()->create();
        Staff::create([
            'user_id' => $staffUser->id,
            'status' => 'active',
            'added_by' => $admin->id,
        ]);

        Livewire::actingAs($staffUser)
            ->test(StaffClients::class)
            ->set('selectedClientId', $client->id)
            ->set('selectedWebsiteId', $website->id)
            ->call('openConfigModal', 'local_grid')
            ->set('dfsLogin', 'staff-dfs@example.com')
            ->set('dfsPassword', 'staff-secret')
            ->set('gmapsKey', 'AIzaStaffKey')
            ->call('saveCredentials')
            ->assertHasNoErrors();

        $integration = WebsiteIntegration::where('website_id', $website->id)
            ->where('integration_type', 'local_grid')
            ->first();

        $this->assertNotNull($integration);
        $this->assertSame('staff-dfs@example.com', $integration->api_credentials['dfs_login'] ?? null);
    }

    public function test_dataforseo_client_uses_per_website_credentials(): void
    {
        [$admin, $client, $website] = $this->createWebsiteFixture();

        WebsiteIntegration::create([
            'website_id' => $website->id,
            'integration_type' => 'local_grid',
            'status' => 'connected',
            'api_credentials' => [
                'dfs_login' => 'site-specific@dfs.test',
                'dfs_password' => 'site-secret',
                'gmaps_key' => 'AIzaSite',
            ],
        ]);

        Http::fake([
            'https://api.dataforseo.com/v3/appendix/user_data' => Http::response([
                'status_code' => 20000,
                'tasks' => [
                    ['result' => [['money' => ['balance' => 42.50]]]],
                ],
            ], 200),
        ]);

        $balance = DataForSeoClient::forWebsite($website->id)->balance();
        $this->assertSame(42.50, $balance);
    }

    public function test_scanner_generates_pins_and_computes_metrics_from_raw_results(): void
    {
        [$admin, $client, $website] = $this->createWebsiteFixture();

        $config = LocalGridConfig::create([
            'website_id' => $website->id,
            'title' => 'Orlando Clinic - ABA Therapy',
            'location' => 'Orlando, FL',
            'keyword' => 'aba therapy',
            'center_lat' => 28.5383355,
            'center_lng' => -81.3792365,
            'target_cid' => '111222333',
            'rows' => 3,
            'cols' => 3,
            'spacing_mi' => 1.0,
            'zoom' => 14,
        ]);

        $scanner = app(LocalGridScannerService::class);
        $pins = $scanner->makePins($config);
        $this->assertCount(9, $pins);

        $run = LocalGridRun::create([
            'grid_config_id' => $config->id,
            'website_id' => $website->id,
            'run_month' => '2026-12',
            'scan_date' => '2026-12-10',
            'status' => 'collecting',
            'total_pins' => 9,
        ]);

        $taskMap = [];
        $raw = [];
        foreach ($pins as $idx => $p) {
            $taskMap[$p['id']] = ['task_id' => 't_' . $p['id'], 'pin' => $p];
            $rank = $idx < 3 ? 1 : ($idx < 6 ? 5 : 25); // 3 top1, 3 rank5, 3 unranked (>20)
            $items = [
                [
                    'type' => 'maps_search',
                    'rank_group' => $rank <= 20 ? $rank : 1,
                    'title' => $rank <= 20 ? 'Aspire Autism' : 'Competitor A',
                    'cid' => $rank <= 20 ? '111222333' : '999888777',
                    'domain' => 'aspireautism.example.com',
                    'rating' => ['value' => 4.9, 'votes_count' => 40],
                ],
            ];
            $raw[$p['id']] = [
                'status_code' => 20000,
                'result' => [['items' => $items]],
            ];
        }

        $final = $scanner->finalizeRunFromRaw($config, $run, $taskMap, $raw);

        $this->assertSame('completed', $final->status);
        $this->assertSame(6, $final->found_count);
        $this->assertSame(3, $final->top1_count);
        $this->assertSame(3, $final->top3_count);
        $this->assertEquals(33.3, $final->solv_pct);
        $this->assertEquals(3.0, $final->arp);

        // Heavy payloads are stored in JSON under storage/app/adscljson, not in DB columns
        $this->assertNull($final->pins_data);
        $this->assertNull($final->competitors_data);
        $this->assertNull($final->task_ids);
        $this->assertNotEmpty($final->report_json_path);
        $this->assertFileExists(storage_path('app/' . $final->report_json_path));

        $payload = $final->readReportJson();
        $this->assertCount(9, $payload['pins']);

        $final->deleteReportJson();
    }

    public function test_local_grid_manager_supports_multiple_predetermined_grids(): void
    {
        [$admin, $client, $website] = $this->createWebsiteFixture();

        Livewire::actingAs($admin)
            ->test(LocalGridManager::class, ['websiteId' => $website->id, 'clientId' => $client->id])
            ->call('openCreateConfigModal')
            ->set('title', 'Orlando - ABA Therapy')
            ->set('location', 'Orlando, FL')
            ->set('keyword', 'aba therapy')
            ->set('centerLat', '28.5383355')
            ->set('centerLng', '-81.3792365')
            ->set('targetCid', '111222333')
            ->call('saveConfig')
            ->assertHasNoErrors();

        Livewire::actingAs($admin)
            ->test(LocalGridManager::class, ['websiteId' => $website->id, 'clientId' => $client->id])
            ->call('openCreateConfigModal')
            ->set('title', 'Tampa - Autism Clinic')
            ->set('location', 'Tampa, FL')
            ->set('keyword', 'autism clinic')
            ->set('centerLat', '27.9505750')
            ->set('centerLng', '-82.4571776')
            ->set('targetCid', '444555666')
            ->call('saveConfig')
            ->assertHasNoErrors();

        $this->assertSame(2, LocalGridConfig::where('website_id', $website->id)->count());
    }

    public function test_collect_results_treats_40102_no_search_results_as_completed_empty_pin(): void
    {
        [$admin, $client, $website] = $this->createWebsiteFixture();

        WebsiteIntegration::create([
            'website_id' => $website->id,
            'integration_type' => 'local_grid',
            'status' => 'connected',
            'api_credentials' => [
                'dfs_login' => 'site@dfs.test',
                'dfs_password' => 'secret',
                'gmaps_key' => '',
            ],
        ]);

        $config = LocalGridConfig::create([
            'website_id' => $website->id,
            'title' => 'Coastal Grid',
            'location' => 'Milford, CT',
            'keyword' => 'vein clinic',
            'center_lat' => 41.2412397,
            'center_lng' => -73.0309884,
            'target_cid' => '111222333',
            'rows' => 3,
            'cols' => 3,
            'spacing_mi' => 1.0,
            'zoom' => 14,
        ]);

        $scanner = app(LocalGridScannerService::class);
        $pins = $scanner->makePins($config);
        $taskMap = [];
        foreach ($pins as $p) {
            $taskMap[$p['id']] = ['task_id' => 'task_' . $p['id'], 'pin' => $p];
        }

        $run = LocalGridRun::create([
            'grid_config_id' => $config->id,
            'website_id' => $website->id,
            'run_month' => '2026-12',
            'scan_date' => '2026-12-10',
            'status' => 'collecting',
            'total_pins' => 9,
            'task_ids' => $taskMap,
        ]);

        Http::fake([
            'https://api.dataforseo.com/v3/serp/google/maps/task_get/advanced/task_r2c2' => Http::response([
                'tasks' => [[
                    'status_code' => 40102,
                    'status_message' => 'No Search Results.',
                    'result' => null,
                ]],
            ], 200),
            'https://api.dataforseo.com/v3/serp/google/maps/task_get/advanced/*' => Http::response([
                'tasks' => [[
                    'status_code' => 20000,
                    'status_message' => 'Ok.',
                    'result' => [[
                        'items' => [[
                            'type' => 'maps_search',
                            'rank_group' => 1,
                            'title' => 'Vein Institute',
                            'cid' => '111222333',
                            'domain' => 'veininstitute.example.com',
                        ]],
                    ]],
                ]],
            ], 200),
        ]);

        $completed = $scanner->collectResults($config, $run, maxPollAttempts: 1, pollSleepSeconds: 0);

        $this->assertSame('completed', $completed->status);
        $this->assertSame(8, $completed->found_count);
        $this->assertSame(9, $completed->collected_pins);
        $completed->deleteReportJson();
    }
}
