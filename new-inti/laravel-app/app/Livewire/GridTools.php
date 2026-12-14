<?php

namespace App\Livewire;

use App\Services\DataForSeoService;
use App\Services\GridSecretsService;
use App\Services\LocalGridService;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;

#[Layout('layouts::app')]
class GridTools extends Component
{
    public ?string $balanceText = null;

    public ?string $errorMessage = null;

    public ?string $successMessage = null;

    public string $logs = '';

    // Find listings / maps
    public string $lookupMode = 'listings';

    public string $lookupQuery = '';

    public string $lookupNear = '';

    public int $lookupRadiusKm = 60;

    public int $lookupZoom = 12;

    /** @var array<int, array<string, mixed>> */
    public array $lookupResults = [];

    // New config / scan form (file-based, no DB)
    public string $client = '';

    public string $shortName = '';

    public string $region = '';

    public string $siteType = 'clinic';

    public string $viewBy = 'location';

    public string $scanDate = '';

    public string $location = '';

    public string $address = '';

    public string $keyword = '';

    public string $lat = '';

    public string $lng = '';

    public string $targetCid = '';

    public string $targetDomain = '';

    public string $category = '';

    public string $rating = '';

    public string $votes = '';

    public function mount(): void
    {
        $this->scanDate = date('Y-m-d');
    }

    public function checkBalance(DataForSeoService $dfs): void
    {
        $this->resetMessages();
        try {
            $bal = $dfs->balance();
            $this->balanceText = sprintf('$%.2f', $bal);
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function runLookup(DataForSeoService $dfs): void
    {
        $this->resetMessages();
        $this->lookupResults = [];

        if (trim($this->lookupQuery) === '' || trim($this->lookupNear) === '') {
            $this->errorMessage = 'Please enter both a business/query and coordinates (lat,lng).';

            return;
        }

        try {
            $res = $this->lookupMode === 'listings'
                ? $dfs->findListings($this->lookupQuery, $this->lookupNear, $this->lookupRadiusKm)
                : $dfs->findMaps($this->lookupQuery, $this->lookupNear, $this->lookupZoom);

            $this->lookupResults = $res['items'];
            $this->successMessage = sprintf(
                'Found %d result(s) · DataForSEO cost $%s',
                count($this->lookupResults),
                (string) $res['cost']
            );
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function useListing(int $index): void
    {
        $it = $this->lookupResults[$index] ?? null;
        if (! $it) {
            return;
        }

        $this->client = (string) ($it['title'] ?? '');
        $this->shortName = $this->client;
        $this->address = (string) ($it['address'] ?? '');
        $this->lat = (string) ($it['latitude'] ?? '');
        $this->lng = (string) ($it['longitude'] ?? '');
        $this->targetCid = (string) ($it['cid'] ?? '');
        $this->targetDomain = (string) ($it['domain'] ?? '');
        $this->category = (string) ($it['category'] ?? '');
        $this->rating = isset($it['rating']['value']) ? (string) $it['rating']['value'] : '';
        $this->votes = isset($it['rating']['votes_count']) ? (string) $it['rating']['votes_count'] : '';

        // Try to infer "City, ST" from address (handles both "Street, City, ST ZIP" and "... , USA")
        $parts = array_values(array_filter(array_map('trim', explode(',', $this->address))));
        if (! empty($parts) && in_array(strtoupper(end($parts)), ['USA', 'US', 'UNITED STATES'], true)) {
            array_pop($parts);
        }
        if (count($parts) >= 2) {
            $city = $parts[count($parts) - 2];
            $stateZip = $parts[count($parts) - 1];
            $state = trim(explode(' ', $stateZip)[0] ?? '');
            $this->location = trim("{$city}, {$state}", ', ');
            if ($this->region === '') {
                $this->region = $this->location;
            }
        }

        $this->successMessage = 'Listing details loaded into the Scan form below.';
    }

    public function saveConfigOnly(): ?string
    {
        $this->resetMessages();

        return $this->persistConfigFiles();
    }

    public function runScanAndCollect(LocalGridService $grids): void
    {
        $this->resetMessages();
        $this->logs = '';
        @set_time_limit(600);

        $configPath = $this->persistConfigFiles();
        if ($configPath === null) {
            return;
        }

        $lines = [];
        $append = static function (string $line) use (&$lines): void {
            $lines[] = '[' . date('H:i:s') . '] ' . $line;
        };

        try {
            $scanRes = $grids->scan($configPath, $append);
            if ($scanRes['stopped_error']) {
                $this->logs = implode("\n", $lines);
                $this->errorMessage = $scanRes['stopped_error'];

                return;
            }

            $append('Collecting results from DataForSEO...');
            $collectRes = $grids->collect(dirname($configPath), $append);
            $append('Done! Center pin on listing: ' . ($collectRes['center_on_listing'] ? 'True' : 'False'));
            $this->logs = implode("\n", $lines);
            $this->successMessage = 'Scan collected and report_data.json generated! Open Dashboard to view it.';
        } catch (Throwable $e) {
            $this->logs = implode("\n", $lines);
            $this->errorMessage = $e->getMessage();
        }
    }

    public function collectRun(string $runDir, LocalGridService $grids): void
    {
        $this->resetMessages();
        $this->logs = '';
        @set_time_limit(600);

        $lines = [];
        $append = static function (string $line) use (&$lines): void {
            $lines[] = '[' . date('H:i:s') . '] ' . $line;
        };

        try {
            $res = $grids->collect($runDir, $append);
            $append('Done! Center pin on listing: ' . ($res['center_on_listing'] ? 'True' : 'False'));
            $this->logs = implode("\n", $lines);
            $this->successMessage = 'Collected ' . basename($runDir) . ' successfully.';
        } catch (Throwable $e) {
            $this->logs = implode("\n", $lines);
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(GridSecretsService $secrets)
    {
        $credStatus = [
            'DFS_LOGIN' => $secrets->has('DFS_LOGIN'),
            'DFS_PASSWORD' => $secrets->has('DFS_PASSWORD'),
            'GMAPS_KEY' => $secrets->has('GMAPS_KEY'),
        ];

        return view('livewire.grid-tools', [
            'credStatus' => $credStatus,
            'pendingRuns' => $this->discoverPendingRuns(),
        ])->layoutData(['title' => 'Scanner & Lookup Tools · Aspire Local Grids']);
    }

    private function persistConfigFiles(): ?string
    {
        if (
            trim($this->client) === ''
            || trim($this->location) === ''
            || trim($this->address) === ''
            || trim($this->keyword) === ''
            || ! is_numeric($this->lat)
            || ! is_numeric($this->lng)
            || trim($this->targetCid) === ''
        ) {
            $this->errorMessage = 'Client, location, address, keyword, numeric lat/lng, and target CID are required.';

            return null;
        }

        $clientSlug = Str::slug($this->client) ?: 'client';
        $date = $this->scanDate !== '' ? $this->scanDate : date('Y-m-d');
        $runSlug = $this->viewBy === 'keyword'
            ? (Str::slug($this->keyword) ?: 'keyword')
            : (Str::slug($this->location) ?: 'location');

        $projectDir = rtrim((string) config('grids.storage_root'), DIRECTORY_SEPARATOR . '/')
            . DIRECTORY_SEPARATOR . $clientSlug
            . DIRECTORY_SEPARATOR . $date;
        $runDir = $projectDir . DIRECTORY_SEPARATOR . $runSlug;

        if (! is_dir($runDir)) {
            mkdir($runDir, 0775, true);
        }

        $metaPath = $projectDir . DIRECTORY_SEPARATOR . 'meta.json';
        $meta = is_file($metaPath)
            ? (json_decode((string) file_get_contents($metaPath), true) ?: [])
            : [
                'title' => ($this->shortName ?: $this->client) . ' Grids',
                'region' => $this->region ?: $this->location,
                'full' => $this->client,
                'short' => $this->shortName ?: $this->client,
                'site' => $this->siteType ?: 'location',
                'keyword' => $this->keyword,
                'view_by' => $this->viewBy,
                'runs' => [],
                'notes' => (object) [],
            ];

        $runs = $meta['runs'] ?? [];
        if (! in_array($runSlug, $runs, true)) {
            $runs[] = $runSlug;
        }
        $meta['runs'] = $runs;
        file_put_contents($metaPath, (string) json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $cfg = [
            'client' => $this->client,
            'location' => $this->location,
            'address' => $this->address,
            'keyword' => $this->keyword,
            'center' => [(float) $this->lat, (float) $this->lng],
            'target_cid' => $this->targetCid,
            'target_domain' => $this->targetDomain !== '' ? $this->targetDomain : null,
        ];
        if ($this->category !== '') {
            $cfg['category'] = $this->category;
        }
        if (is_numeric($this->rating)) {
            $cfg['rating'] = (float) $this->rating;
        }
        if (is_numeric($this->votes)) {
            $cfg['votes'] = (int) $this->votes;
        }

        $configPath = $runDir . DIRECTORY_SEPARATOR . 'config.json';
        file_put_contents($configPath, (string) json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $this->successMessage = "Saved config to {$configPath}";

        return $configPath;
    }

    /**
     * @return array<int, array{dir: string, label: string, has_report: bool}>
     */
    private function discoverPendingRuns(): array
    {
        $root = (string) config('grids.storage_root');
        if (! is_dir($root)) {
            return [];
        }

        $runs = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
        foreach ($it as $file) {
            if ($file->isFile() && $file->getFilename() === 'scan_state.json') {
                $dir = dirname($file->getPathname());
                $hasReport = is_file($dir . DIRECTORY_SEPARATOR . 'report_data.json');
                if (! $hasReport) {
                    $rel = ltrim(str_replace(['\\', str_replace('\\', '/', $root)], ['/', ''], str_replace('\\', '/', $dir)), '/');
                    $runs[] = [
                        'dir' => $dir,
                        'label' => $rel,
                        'has_report' => false,
                    ];
                }
            }
        }

        return $runs;
    }

    private function resetMessages(): void
    {
        $this->errorMessage = null;
        $this->successMessage = null;
    }
}
