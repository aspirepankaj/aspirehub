<?php

namespace Tests\Feature;

use App\Livewire\GridDashboard;
use App\Livewire\GridTools;
use App\Services\GoogleStaticMapService;
use App\Services\LocalGridService;
use Livewire\Livewire;
use Tests\TestCase;

class LocalGridTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Prevent external Google Static Maps API calls during automated tests
        $this->app->bind(GoogleStaticMapService::class, function () {
            return new class($this->app->make(\App\Services\GridSecretsService::class)) extends GoogleStaticMapService
            {
                public function getMapDataUri(string $runDir, array $center, bool $fetchIfMissing = true): ?string
                {
                    return null;
                }
            };
        });
    }

    public function test_dashboard_page_renders_sample_data_without_database(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Terrain Health');
        $response->assertSee('functional medicine');
        $response->assertSee('Who else shows up');
    }

    public function test_tools_page_renders_without_database(): void
    {
        $response = $this->get('/tools');

        $response->assertStatus(200);
        $response->assertSee('Local Rank Grid Runner');
        $response->assertSee('DataForSEO Balance');
    }

    public function test_livewire_dashboard_interactions_and_exports(): void
    {
        Livewire::test(GridDashboard::class)
            ->assertSet('projectId', 'sample-data/terrain-health/2026-12-02')
            ->assertSet('selectedSlug', 'functional-medicine')
            ->call('selectCompetitor', '8427983026365387170')
            ->assertSet('viewCid', '8427983026365387170')
            ->call('selectRun', 'sibo-treatment')
            ->assertSet('selectedSlug', 'sibo-treatment')
            ->assertSet('viewCid', '14697483524556723266')
            ->call('selectPin', 'r0c0')
            ->assertSet('selectedPinId', 'r0c0')
            ->set('showCompetitors', true)
            ->assertSet('showCompetitors', true)
            ->call('toggleShowAll')
            ->assertSet('showAllResults', true)
            ->call('downloadCsv', 'pins')
            ->assertFileDownloaded('pins.csv')
            ->call('downloadCsv', 'locations')
            ->assertFileDownloaded('locations.csv')
            ->call('downloadCsv', 'competitors')
            ->assertFileDownloaded('competitors.csv')
            ->call('downloadHtml')
            ->assertFileDownloaded('terrain-health-grids.html');

        Livewire::test(GridTools::class)
            ->set('lookupResults', [[
                'title' => 'Vein Institute',
                'address' => '51 Roses Mill Rd, Milford, CT 06460',
                'latitude' => 41.2412397,
                'longitude' => -73.0309884,
                'cid' => '18010125847605705756',
                'domain' => 'veininstitute.com',
                'category' => 'Medical clinic',
                'rating' => ['value' => 4.9, 'votes_count' => 120],
            ]])
            ->call('useListing', 0)
            ->assertSet('client', 'Vein Institute')
            ->assertSet('targetCid', '18010125847605705756')
            ->assertSet('location', 'Milford, CT');
    }

    public function test_make_pins_matches_python_grid_coordinates(): void
    {
        $grids = $this->app->make(LocalGridService::class);
        $pins = $grids->makePins([
            'center' => [41.2071604, -73.4302852],
            'rows' => 5,
            'cols' => 5,
            'spacing_mi' => 1.0,
        ]);

        $this->assertCount(25, $pins);

        $centerPin = collect($pins)->firstWhere('id', 'r2c2');
        $this->assertSame(41.2071604, $centerPin['lat']);
        $this->assertSame(-73.4302852, $centerPin['lng']);

        $topLeft = collect($pins)->firstWhere('id', 'r0c0');
        $this->assertSame(41.2361459, $topLeft['lat']);
        $this->assertSame(-73.4687169, $topLeft['lng']);
    }

    public function test_artisan_grid_export_and_build_commands(): void
    {
        $tmpDir = storage_path('app/test-export-' . uniqid());
        $tmpHtml = $tmpDir . DIRECTORY_SEPARATOR . 'terrain-test.html';

        try {
            $this->artisan('grid:export', [
                'meta' => 'storage/app/grids/sample-data/terrain-health/2026-12-02/meta.json',
                'output_folder' => $tmpDir,
            ])->assertExitCode(0);

            $this->assertFileExists($tmpDir . DIRECTORY_SEPARATOR . 'pins.csv');
            $this->assertFileExists($tmpDir . DIRECTORY_SEPARATOR . 'locations.csv');
            $this->assertFileExists($tmpDir . DIRECTORY_SEPARATOR . 'competitors.csv');

            $this->artisan('grid:build', [
                'meta' => 'storage/app/grids/sample-data/terrain-health/2026-12-02/meta.json',
                'output' => $tmpHtml,
            ])->assertExitCode(0);

            $this->assertFileExists($tmpHtml);
            $this->assertStringContainsString('Terrain Health', (string) file_get_contents($tmpHtml));
        } finally {
            foreach (['pins.csv', 'locations.csv', 'competitors.csv', 'terrain-test.html'] as $f) {
                @unlink($tmpDir . DIRECTORY_SEPARATOR . $f);
            }
            @rmdir($tmpDir);
        }
    }
}
