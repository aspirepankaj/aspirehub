<?php

namespace App\Modules\CRM\LocalGrid\Livewire;

use App\Jobs\RunLocalGridScanJob;
use App\Modules\CRM\LocalGrid\Models\LocalGridConfig;
use App\Modules\CRM\LocalGrid\Models\LocalGridRun;
use App\Services\LocalGrid\DataForSeoClient;
use App\Services\LocalGrid\LocalGridScannerService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class LocalGridManager extends Component
{
    public int $websiteId = 0;
    public int $clientId = 0;
    public bool $readOnly = false;

    public ?int $selectedConfigId = null;
    public string $selectedLocation = '';
    public ?int $selectedRunId = null;
    public ?int $compareRunId = null;
    public string $selectedPinId = '';
    public string $viewCid = '';

    // Config Modal State
    public bool $showConfigModal = false;
    public ?int $editingConfigId = null;
    public string $title = '';
    public string $shortName = '';
    public string $location = '';
    public string $region = '';
    public string $address = '';
    public string $keyword = '';
    public string $centerLat = '';
    public string $centerLng = '';
    public string $targetCid = '';
    public string $targetDomain = '';
    public string $siteType = 'clinic';
    public string $viewBy = 'location';
    public string $category = '';
    public string $rating = '';
    public string $votes = '';
    public int $rows = 5;
    public int $cols = 5;
    public float $spacingMi = 1.0;
    public int $zoom = 14;

    // Business Lookup inside Config Modal
    public string $lookupMode = 'listings';
    public string $lookupQuery = '';
    public string $lookupCoords = '';
    public int $lookupRadiusKm = 60;
    public array $lookupResults = [];
    public ?string $lookupError = null;

    // Scan Trigger State
    public string $scanDate = '';

    public function mount(int $websiteId, int $clientId = 0, bool $readOnly = false): void
    {
        $this->websiteId = $websiteId;
        $this->clientId = $clientId;
        $this->readOnly = $readOnly;
        $this->scanDate = date('Y-m-d');
        $this->selectDefaultConfigAndRun();
    }

    public function selectLocation(string $location): void
    {
        $this->selectedLocation = $location;
        $first = LocalGridConfig::where('website_id', $this->websiteId)
            ->where('is_active', true)
            ->where('location', $location)
            ->orderBy('keyword')
            ->first();

        if ($first) {
            $this->selectConfig($first->id);
        }
    }

    public function selectConfig(int $configId): void
    {
        $this->selectedConfigId = $configId;
        $cfg = LocalGridConfig::where('website_id', $this->websiteId)->find($configId);
        if ($cfg) {
            $this->selectedLocation = trim((string) $cfg->location) !== '' ? trim((string) $cfg->location) : 'Other';
        }
        $this->selectedRunId = null;
        $this->compareRunId = null;
        $this->selectedPinId = '';
        $this->viewCid = '';
        $this->selectDefaultRunForConfig();
    }

    public function updatedSelectedRunId(): void
    {
        $this->selectedPinId = '';
        $this->viewCid = '';
        $this->autoSelectCenterPin();
    }

    public function selectPin(string $pinId): void
    {
        $this->selectedPinId = $pinId;
    }

    public function selectCompetitor(string $cid): void
    {
        $this->viewCid = ($this->viewCid === $cid) ? '' : $cid;
    }

    public function openCreateConfigModal(): void
    {
        if ($this->readOnly) {
            return;
        }
        $this->resetConfigForm();
        $this->showConfigModal = true;
    }

    public function openEditConfigModal(int $configId): void
    {
        if ($this->readOnly) {
            return;
        }
        $cfg = LocalGridConfig::where('website_id', $this->websiteId)->find($configId);
        if (!$cfg) {
            return;
        }

        $this->editingConfigId = $cfg->id;
        $this->title = $cfg->title;
        $this->shortName = (string) ($cfg->short_name ?? '');
        $this->location = $cfg->location;
        $this->region = (string) ($cfg->region ?? '');
        $this->address = (string) ($cfg->address ?? '');
        $this->keyword = $cfg->keyword;
        $this->centerLat = (string) $cfg->center_lat;
        $this->centerLng = (string) $cfg->center_lng;
        $this->targetCid = $cfg->target_cid;
        $this->targetDomain = (string) ($cfg->target_domain ?? '');
        $this->siteType = (string) ($cfg->site_type ?: 'clinic');
        $this->viewBy = (string) ($cfg->view_by ?: 'location');
        $this->category = (string) ($cfg->category ?? '');
        $this->rating = $cfg->rating !== null ? (string) $cfg->rating : '';
        $this->votes = $cfg->votes !== null ? (string) $cfg->votes : '';
        $this->rows = $cfg->rows;
        $this->cols = $cfg->cols;
        $this->spacingMi = $cfg->spacing_mi;
        $this->zoom = $cfg->zoom;
        $this->lookupQuery = $cfg->title;
        $this->lookupCoords = $cfg->center_lat . ',' . $cfg->center_lng;
        $this->lookupResults = [];
        $this->lookupError = null;
        $this->showConfigModal = true;
    }

    public function closeConfigModal(): void
    {
        $this->showConfigModal = false;
        $this->resetConfigForm();
    }

    public function lookupBusiness(): void
    {
        if ($this->readOnly) {
            return;
        }
        $this->lookupError = null;
        $this->lookupResults = [];

        if (trim($this->lookupQuery) === '' || !str_contains($this->lookupCoords, ',')) {
            $this->lookupError = 'Enter a business name/query and coordinates (lat,lng).';
            return;
        }

        try {
            $dfs = DataForSeoClient::forWebsite($this->websiteId);
            if ($this->lookupMode === 'listings') {
                $res = $dfs->findListings(trim($this->lookupQuery), trim($this->lookupCoords), max(1, (int) $this->lookupRadiusKm));
                $items = array_values(array_filter(
                    $res['items'] ?? [],
                    static fn (array $i): bool => !empty($i['cid'])
                ));
            } else {
                $res = $dfs->findMaps(trim($this->lookupQuery), trim($this->lookupCoords), 12);
                $items = array_values(array_filter(
                    $res['items'] ?? [],
                    static fn (array $i): bool => ($i['type'] ?? null) === 'maps_search' && !empty($i['cid'])
                ));
            }

            $this->lookupResults = array_map(static fn (array $i): array => [
                'title' => (string) ($i['title'] ?? ''),
                'address' => (string) ($i['address'] ?? ''),
                'cid' => (string) ($i['cid'] ?? ''),
                'domain' => (string) ($i['domain'] ?? ''),
                'category' => (string) ($i['category'] ?? ''),
                'lat' => $i['latitude'] ?? '',
                'lng' => $i['longitude'] ?? '',
                'rating' => $i['rating']['value'] ?? null,
                'votes' => $i['rating']['votes_count'] ?? null,
            ], array_slice($items, 0, 10));

            if (empty($this->lookupResults)) {
                $this->lookupError = 'No Google Maps listings found near those coordinates.';
            }
        } catch (Throwable $e) {
            $this->lookupError = $e->getMessage();
        }
    }

    public function applyLookupResult(int $index): void
    {
        if ($this->readOnly) {
            return;
        }
        $item = $this->lookupResults[$index] ?? null;
        if (!$item) {
            return;
        }

        if ($this->title === '') {
            $this->title = $item['title'];
        }
        if ($this->shortName === '') {
            $this->shortName = $item['title'];
        }
        $this->address = $item['address'];
        if ($this->location === '' && $item['address'] !== '') {
            $parts = array_map('trim', explode(',', $item['address']));
            $this->location = count($parts) >= 2 ? ($parts[count($parts) - 2] ?? $item['address']) : $item['address'];
            if ($this->region === '') {
                $this->region = $this->location;
            }
        }
        $this->centerLat = (string) $item['lat'];
        $this->centerLng = (string) $item['lng'];
        $this->targetCid = (string) $item['cid'];
        $this->targetDomain = (string) $item['domain'];
        $this->category = (string) $item['category'];
        $this->rating = $item['rating'] !== null ? (string) $item['rating'] : '';
        $this->votes = $item['votes'] !== null ? (string) $item['votes'] : '';
    }

    public function saveConfig(): void
    {
        if ($this->readOnly) {
            return;
        }
        $this->validate([
            'title' => 'required|string|max:160',
            'location' => 'required|string|max:160',
            'keyword' => 'required|string|max:200',
            'centerLat' => 'required|numeric|between:-90,90',
            'centerLng' => 'required|numeric|between:-180,180',
            'targetCid' => 'required|string|max:80',
            'rows' => 'required|integer|min:3|max:9',
            'cols' => 'required|integer|min:3|max:9',
            'spacingMi' => 'required|numeric|min:0.2|max:25',
            'zoom' => 'required|integer|min:8|max:18',
        ]);

        $payload = [
            'website_id' => $this->websiteId,
            'title' => trim($this->title),
            'short_name' => trim($this->shortName) ?: trim($this->title),
            'location' => trim($this->location),
            'region' => trim($this->region) ?: trim($this->location),
            'address' => trim($this->address) ?: null,
            'keyword' => trim($this->keyword),
            'center_lat' => (float) $this->centerLat,
            'center_lng' => (float) $this->centerLng,
            'target_cid' => trim($this->targetCid),
            'target_domain' => trim($this->targetDomain) ?: null,
            'site_type' => trim($this->siteType) ?: 'clinic',
            'view_by' => in_array($this->viewBy, ['location', 'keyword'], true) ? $this->viewBy : 'location',
            'category' => trim($this->category) ?: null,
            'rating' => $this->rating !== '' ? (float) $this->rating : null,
            'votes' => $this->votes !== '' ? (int) $this->votes : null,
            'rows' => $this->rows,
            'cols' => $this->cols,
            'spacing_mi' => $this->spacingMi,
            'zoom' => $this->zoom,
            'depth' => 100,
            'device' => 'mobile',
            'os' => 'android',
            'search_this_area' => false,
            'is_active' => true,
        ];

        if ($this->editingConfigId) {
            $cfg = LocalGridConfig::where('website_id', $this->websiteId)->findOrFail($this->editingConfigId);
            $cfg->update($payload);
            session()->flash('success', 'Grid view updated.');
        } else {
            $payload['created_by'] = Auth::id();
            $cfg = LocalGridConfig::create($payload);
            $this->selectedConfigId = $cfg->id;
            session()->flash('success', 'Predetermined grid view saved.');
        }

        $this->closeConfigModal();
        $this->dispatch('local-grid-modal-close');
        $this->selectDefaultRunForConfig();
    }

    public function deleteConfig(int $configId): void
    {
        if ($this->readOnly) {
            return;
        }
        $cfg = LocalGridConfig::where('website_id', $this->websiteId)->find($configId);
        if (!$cfg) {
            return;
        }

        $cfg->delete();
        if ($this->selectedConfigId === $configId) {
            $this->selectedConfigId = null;
            $this->selectedRunId = null;
            $this->compareRunId = null;
            $this->selectedPinId = '';
            $this->selectDefaultConfigAndRun();
        }
        session()->flash('success', 'Grid view removed.');
    }

    public function runScan(LocalGridScannerService $scanner): void
    {
        if ($this->readOnly || !$this->selectedConfigId) {
            return;
        }

        $config = LocalGridConfig::where('website_id', $this->websiteId)->find($this->selectedConfigId);
        if (!$config) {
            return;
        }

        try {
            // Verify per-website credentials exist before queuing
            DataForSeoClient::forWebsite($this->websiteId);
        } catch (Throwable $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        $date = $this->scanDate ?: date('Y-m-d');
        $run = LocalGridRun::create([
            'grid_config_id' => $config->id,
            'website_id' => $this->websiteId,
            'run_month' => substr($date, 0, 7),
            'scan_date' => $date,
            'status' => 'pending',
            'total_pins' => max(1, $config->rows * $config->cols),
            'triggered_by' => Auth::id(),
            'started_at' => now(),
        ]);

        if (config('queue.default') === 'sync') {
            try {
                $run = $scanner->postTasks($config, $run);
                $run = $scanner->collectResults($config, $run, maxPollAttempts: 1, pollSleepSeconds: 0);
                $this->selectedRunId = $run->id;
                $this->autoSelectCenterPin();
                if ($run->status === 'completed') {
                    session()->flash('success', 'Scan completed!');
                }
            } catch (Throwable $e) {
                $this->selectedRunId = $run->id;
                session()->flash('error', $e->getMessage());
            }
            return;
        }

        RunLocalGridScanJob::dispatch($run->id);

        $this->selectedRunId = $run->id;
        session()->flash('success', 'Monthly scan started! Pins are being posted & collected.');
    }

    public function pollActiveRun(LocalGridScannerService $scanner): void
    {
        if (!$this->selectedRunId) {
            return;
        }

        $run = LocalGridRun::where('website_id', $this->websiteId)->find($this->selectedRunId);
        if (!$run || !in_array($run->status, ['pending', 'posting', 'collecting'], true)) {
            return;
        }

        $this->collectPending($run->id, $scanner);
    }

    public function collectPending(int $runId, LocalGridScannerService $scanner): void
    {
        $run = LocalGridRun::where('website_id', $this->websiteId)->find($runId);
        if (!$run || !$run->config) {
            return;
        }

        try {
            if (empty($run->task_ids)) {
                $run = $scanner->postTasks($run->config, $run);
            }
            $run = $scanner->collectResults($run->config, $run, maxPollAttempts: 1, pollSleepSeconds: 0);
            $this->selectedRunId = $run->id;
            $this->autoSelectCenterPin();

            if ($run->status === 'completed') {
                session()->flash('success', 'Scan results collected successfully!');
            }
        } catch (Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function downloadCsv(string $dataset): ?StreamedResponse
    {
        $run = $this->selectedRunId
            ? LocalGridRun::where('website_id', $this->websiteId)->find($this->selectedRunId)
            : null;

        if (!$run || $run->status !== 'completed') {
            return null;
        }

        $payload = $run->readReportJson();
        $rows = [];
        if ($dataset === 'pins') {
            $rows[] = ['Pin ID', 'Row', 'Col', 'Lat', 'Lng', 'Target Rank', 'Top 1 Business', 'Top 1 CID'];
            foreach ($payload['pins'] ?? [] as $p) {
                $top1 = $p['top'][0] ?? [];
                $rows[] = [
                    $p['id'] ?? '',
                    $p['row'] ?? '',
                    $p['col'] ?? '',
                    $p['lat'] ?? '',
                    $p['lng'] ?? '',
                    $p['rank'] ?? '20+',
                    $top1['n'] ?? '',
                    $top1['c'] ?? '',
                ];
            }
        } elseif ($dataset === 'competitors') {
            $rows[] = ['Name', 'CID', 'Target', 'Domain', 'SoLV %', 'ARP', 'ATRP', 'Found Pins', 'Top 1', 'Rating', 'Reviews'];
            foreach ($payload['competitors'] ?? [] as $c) {
                $rows[] = [
                    $c['name'] ?? '',
                    $c['cid'] ?? '',
                    !empty($c['target']) ? 'YES' : 'NO',
                    $c['domain'] ?? '',
                    $c['solv'] ?? 0,
                    $c['arp'] ?? '',
                    $c['atrp'] ?? '',
                    $c['found'] ?? 0,
                    $c['top1'] ?? 0,
                    $c['rating'] ?? '',
                    $c['votes'] ?? '',
                ];
            }
        } else {
            return null;
        }

        $filename = "local-grid-{$dataset}-{$run->run_month}.csv";

        return response()->streamDownload(static function () use ($rows): void {
            $out = fopen('php://output', 'w');
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function render(LocalGridScannerService $scanner)
    {
        $configs = LocalGridConfig::where('website_id', $this->websiteId)
            ->where('is_active', true)
            ->with(['latestCompletedRun'])
            ->orderBy('location')
            ->orderBy('keyword')
            ->get();

        if ($this->selectedConfigId && !$configs->contains('id', $this->selectedConfigId)) {
            $this->selectedConfigId = null;
        }
        if (!$this->selectedConfigId && $configs->isNotEmpty()) {
            $this->selectedConfigId = $configs->first()->id;
        }

        $selectedConfig = $this->selectedConfigId ? $configs->firstWhere('id', $this->selectedConfigId) : null;

        $locations = $configs->groupBy(function ($c) {
            $loc = trim((string) $c->location);
            return $loc !== '' ? $loc : 'Other';
        });

        $activeLocation = $this->selectedLocation;
        if ($activeLocation === '' || !$locations->has($activeLocation)) {
            $selectedLoc = $selectedConfig ? trim((string) $selectedConfig->location) : '';
            $activeLocation = ($selectedLoc !== '' && $locations->has($selectedLoc))
                ? $selectedLoc
                : (string) ($locations->keys()->first() ?? '');
            $this->selectedLocation = $activeLocation;
        }
        $locationConfigs = $activeLocation !== '' ? $locations->get($activeLocation, collect()) : $configs;
        $runs = $selectedConfig
            ? LocalGridRun::where('grid_config_id', $selectedConfig->id)
                ->orderByDesc('scan_date')
                ->orderByDesc('id')
                ->get()
            : collect();

        if ($this->selectedRunId && !$runs->contains('id', $this->selectedRunId)) {
            $this->selectedRunId = null;
        }
        if (!$this->selectedRunId && $runs->isNotEmpty()) {
            $completed = $runs->firstWhere('status', 'completed');
            $this->selectedRunId = ($completed ?? $runs->first())->id;
            $this->autoSelectCenterPin();
        }

        $activeRun = $this->selectedRunId ? $runs->firstWhere('id', $this->selectedRunId) : null;
        $compareRun = ($this->compareRunId && $this->compareRunId !== $this->selectedRunId)
            ? $runs->firstWhere('id', $this->compareRunId)
            : null;

        $projectedPins = [];
        $projectedCompetitors = [];
        $activeCompetitors = [];
        $selectedPin = null;
        $viewedCompetitor = null;
        if ($selectedConfig && $activeRun && $activeRun->status === 'completed') {
            $reportPayload = $activeRun->readReportJson();
            $activeCompetitors = $reportPayload['competitors'] ?? [];
            if ($this->viewCid !== '') {
                $viewedCompetitor = collect($activeCompetitors)->firstWhere('cid', $this->viewCid);
            }
            $mapZoom = $scanner->chooseMapZoom($selectedConfig);
            foreach ($reportPayload['pins'] ?? [] as $pin) {
                $pt = $scanner->projectPoint(
                    (float) $pin['lat'],
                    (float) $pin['lng'],
                    (float) $selectedConfig->center_lat,
                    (float) $selectedConfig->center_lng,
                    $mapZoom
                );
                $pin['px'] = $pt['x'];
                $pin['py'] = $pt['y'];
                $pin['display_rank'] = $viewedCompetitor
                    ? ($viewedCompetitor['ranks'][$pin['id']] ?? null)
                    : ($pin['rank'] ?? null);
                $pin['is_center'] = ((int) $pin['row'] === intdiv($selectedConfig->rows - 1, 2))
                    && ((int) $pin['col'] === intdiv($selectedConfig->cols - 1, 2));
                $projectedPins[] = $pin;

                if ($pin['id'] === $this->selectedPinId) {
                    $selectedPin = $pin;
                }
            }
            if (!$selectedPin && !empty($projectedPins)) {
                $selectedPin = collect($projectedPins)->firstWhere('is_center', true) ?? $projectedPins[0];
                $this->selectedPinId = $selectedPin['id'];
            }

            foreach ($activeCompetitors as $comp) {
                if (!empty($comp['target']) || empty($comp['lat']) || empty($comp['lng'])) {
                    continue;
                }
                $cpt = $scanner->projectPoint(
                    (float) $comp['lat'],
                    (float) $comp['lng'],
                    (float) $selectedConfig->center_lat,
                    (float) $selectedConfig->center_lng,
                    $mapZoom
                );
                if ($cpt['x'] >= 0 && $cpt['x'] <= 640 && $cpt['y'] >= 0 && $cpt['y'] <= 640) {
                    $projectedCompetitors[] = [
                        'name' => (string) ($comp['name'] ?? 'Competitor'),
                        'atrp' => $comp['atrp'] ?? null,
                        'solv' => $comp['solv'] ?? null,
                        'px' => $cpt['x'],
                        'py' => $cpt['y'],
                    ];
                }
            }
        }

        return view('modules.crm.local-grid.livewire.local-grid-manager', [
            'configs' => $configs,
            'locations' => $locations,
            'activeLocation' => $activeLocation,
            'locationConfigs' => $locationConfigs,
            'selectedConfig' => $selectedConfig,
            'runs' => $runs,
            'activeRun' => $activeRun,
            'compareRun' => $compareRun,
            'projectedPins' => $projectedPins,
            'projectedCompetitors' => $projectedCompetitors,
            'activeCompetitors' => $activeCompetitors,
            'viewedCompetitor' => $viewedCompetitor,
            'selectedPin' => $selectedPin,
        ]);
    }

    private function selectDefaultConfigAndRun(): void
    {
        $first = LocalGridConfig::where('website_id', $this->websiteId)
            ->where('is_active', true)
            ->orderBy('title')
            ->first();

        $this->selectedConfigId = $first?->id;
        $this->selectDefaultRunForConfig();
    }

    private function selectDefaultRunForConfig(): void
    {
        if (!$this->selectedConfigId) {
            $this->selectedRunId = null;
            return;
        }

        $run = LocalGridRun::where('grid_config_id', $this->selectedConfigId)
            ->orderByRaw("CASE WHEN status = 'completed' THEN 0 ELSE 1 END")
            ->orderByDesc('scan_date')
            ->orderByDesc('id')
            ->first();

        $this->selectedRunId = $run?->id;
        $this->autoSelectCenterPin();
    }

    private function autoSelectCenterPin(): void
    {
        if (!$this->selectedConfigId) {
            return;
        }
        $cfg = LocalGridConfig::find($this->selectedConfigId);
        if (!$cfg) {
            return;
        }
        $midR = intdiv($cfg->rows - 1, 2);
        $midC = intdiv($cfg->cols - 1, 2);
        $this->selectedPinId = "r{$midR}c{$midC}";
    }

    private function resetConfigForm(): void
    {
        $this->editingConfigId = null;
        $this->title = '';
        $this->shortName = '';
        $this->location = '';
        $this->region = '';
        $this->address = '';
        $this->keyword = '';
        $this->centerLat = '';
        $this->centerLng = '';
        $this->targetCid = '';
        $this->targetDomain = '';
        $this->siteType = 'clinic';
        $this->viewBy = 'location';
        $this->category = '';
        $this->rating = '';
        $this->votes = '';
        $this->rows = 5;
        $this->cols = 5;
        $this->spacingMi = 1.0;
        $this->zoom = 14;
        $this->lookupQuery = '';
        $this->lookupCoords = '';
        $this->lookupResults = [];
        $this->lookupError = null;
    }
}
