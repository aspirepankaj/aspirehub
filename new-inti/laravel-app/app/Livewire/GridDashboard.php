<?php

namespace App\Livewire;

use App\Services\LocalGridService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

#[Layout('layouts::app')]
class GridDashboard extends Component
{
    #[Url(as: 'project', except: '')]
    public string $projectId = '';

    #[Url(as: 'run', except: '')]
    public string $selectedSlug = '';

    public string $selectedPinId = '';

    public string $viewCid = '';

    public bool $showCompetitors = false;

    public bool $showAllResults = false;

    public ?string $notice = null;

    public function mount(LocalGridService $grids): void
    {
        $projects = $grids->discoverProjects();
        if (empty($projects)) {
            return;
        }

        $ids = array_column($projects, 'id');
        if ($this->projectId === '' || ! in_array($this->projectId, $ids, true)) {
            $ready = array_values(array_filter($projects, static fn (array $p): bool => $p['ready_runs'] > 0));
            $this->projectId = $ready[0]['id'] ?? $projects[0]['id'];
        }

        $this->initializeRunSelection($grids);
    }

    public function updatedProjectId(LocalGridService $grids): void
    {
        $this->selectedSlug = '';
        $this->selectedPinId = '';
        $this->viewCid = '';
        $this->showAllResults = false;
        $this->initializeRunSelection($grids);
    }

    public function selectRun(string $slug, LocalGridService $grids): void
    {
        $this->selectedSlug = $slug;
        $this->selectedPinId = '';
        $this->viewCid = '';
        $this->showAllResults = false;
        $this->initializeRunSelection($grids);
    }

    public function selectPin(string $pinId): void
    {
        $this->selectedPinId = $pinId;
        $this->showAllResults = false;
    }

    public function selectCompetitor(string $cid): void
    {
        $this->viewCid = $cid;
    }

    public function toggleShowAll(): void
    {
        $this->showAllResults = ! $this->showAllResults;
    }

    public function downloadHtml(LocalGridService $grids): ?StreamedResponse
    {
        $project = $this->findCurrentProject($grids);
        if (! $project) {
            return null;
        }

        try {
            $built = $grids->buildData($project['meta_path'], fetchMap: true);
        } catch (Throwable $e) {
            $this->notice = $e->getMessage();
            $built = $grids->buildData($project['meta_path'], fetchMap: false);
        }

        $html = $grids->renderStandaloneHtmlString($built['meta'], $built['all']);
        $filename = preg_replace('/[^a-z0-9\-]+/i', '-', strtolower((string) ($built['meta']['short'] ?? 'aspire'))) . '-grids.html';

        return response()->streamDownload(static function () use ($html): void {
            echo $html;
        }, $filename, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public function downloadCsv(string $dataset, LocalGridService $grids): ?StreamedResponse
    {
        if (! in_array($dataset, ['pins', 'locations', 'competitors'], true)) {
            return null;
        }

        $project = $this->findCurrentProject($grids);
        if (! $project) {
            return null;
        }

        $csv = $grids->csvString($project['meta_path'], $dataset);

        return response()->streamDownload(static function () use ($csv): void {
            echo $csv;
        }, "{$dataset}.csv", ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function render(LocalGridService $grids)
    {
        $projects = $grids->discoverProjects();
        $project = $this->findCurrentProject($grids, $projects);

        if (! $project) {
            return view('livewire.grid-dashboard', [
                'projects' => [],
                'project' => null,
                'built' => null,
                'activeRun' => null,
                'analysis' => null,
                'portfolio' => null,
                'projectedPins' => [],
                'projectedComps' => [],
                'homePoint' => null,
                'homeOnPin' => false,
                'selectedPin' => null,
            ])->layoutData(['title' => 'Aspire Local Rank Grids']);
        }

        $this->notice = null;
        try {
            $built = $grids->buildData($project['meta_path'], fetchMap: true);
        } catch (Throwable $e) {
            $this->notice = 'Static map fetch note: ' . $e->getMessage() . ' (Showing grid overlay without basemap image.)';
            $built = $grids->buildData($project['meta_path'], fetchMap: false);
        }

        $all = $built['all'];
        $meta = $built['meta'];

        if (empty($all)) {
            return view('livewire.grid-dashboard', [
                'projects' => $projects,
                'project' => $project,
                'built' => $built,
                'activeRun' => null,
                'analysis' => null,
                'portfolio' => null,
                'projectedPins' => [],
                'projectedComps' => [],
                'homePoint' => null,
                'homeOnPin' => false,
                'selectedPin' => null,
            ])->layoutData(['title' => $meta['title'] ?? 'Aspire Local Rank Grids']);
        }

        $activeRun = $this->findActiveRun($all);
        $data = $activeRun['data'];
        $map = $activeRun['map'];

        if ($this->viewCid === '') {
            $this->viewCid = (string) $data['targetCid'];
        }
        if ($this->selectedPinId === '') {
            $this->selectedPinId = $this->defaultPinId($data);
        }

        $short = (string) ($meta['short'] ?? $data['client']);
        $site = (string) ($meta['site'] ?? 'location');
        $analysis = $grids->analyzeRun($data, $short, $site);

        if (! isset($analysis['byCid'][$this->viewCid])) {
            $this->viewCid = (string) $data['targetCid'];
        }

        // Portfolio summary
        $totPins = 0;
        $totTop3 = 0;
        $totTop1 = 0;
        $totSum = 0.0;
        foreach ($all as $run) {
            $d = $run['data'];
            $n = count($d['pins']);
            $totPins += $n;
            $totTop3 += (int) round((float) $d['metrics']['solv'] * $n / 100);
            $totTop1 += (int) $d['metrics']['top1'];
            $totSum += (float) $d['metrics']['atrp'] * $n;
        }
        $portfolio = [
            'count' => count($all),
            'label' => ($meta['view_by'] ?? 'location') === 'keyword' ? 'keywords' : 'locations',
            'pins' => $totPins,
            'top3' => $totTop3,
            'pct' => $totPins > 0 ? (int) round(100 * $totTop3 / $totPins) : 0,
            'top1' => $totTop1,
            'avg' => $totPins > 0 ? number_format($totSum / $totPins, 2) : '0.00',
        ];

        // Project SVG coordinates
        $focus = $analysis['byCid'][$this->viewCid];
        $projectedPins = [];
        $selectedPin = null;
        foreach ($data['pins'] as $p) {
            $pt = $grids->projectPoint((float) $p['lat'], (float) $p['lng'], $map['center'], (int) $map['zoom'], (int) $map['w'], (int) $map['h']);
            $r = $focus['ranks'][$p['id']] ?? null;
            $projectedPins[] = array_merge($p, [
                'svg_x' => $pt['x'],
                'svg_y' => $pt['y'],
                'focus_rank' => $r,
                'fill' => LocalGridService::rankColor($r !== null ? (int) $r : null),
            ]);
            if ($p['id'] === $this->selectedPinId) {
                $selectedPin = $p;
            }
        }
        if ($selectedPin === null) {
            $selectedPin = $data['pins'][0];
            $this->selectedPinId = $selectedPin['id'];
        }

        $target = $analysis['target'];
        $homePoint = $grids->projectPoint((float) $target['lat'], (float) $target['lng'], $map['center'], (int) $map['zoom'], (int) $map['w'], (int) $map['h']);
        $homeOnPin = false;
        foreach ($projectedPins as $pp) {
            if (hypot($pp['svg_x'] - $homePoint['x'], $pp['svg_y'] - $homePoint['y']) < 4.0) {
                $homeOnPin = true;
                break;
            }
        }

        $projectedComps = [];
        $targetCid = (string) $data['targetCid'];
        if ($this->showCompetitors || $this->viewCid !== $targetCid) {
            foreach ($data['comps'] as $c) {
                $cid = (string) $c['cid'];
                if ($cid === $targetCid) {
                    continue;
                }
                if (! $this->showCompetitors && $cid !== $this->viewCid) {
                    continue;
                }
                if (! isset($c['lat'], $c['lng'])) {
                    continue;
                }
                $pt = $grids->projectPoint((float) $c['lat'], (float) $c['lng'], $map['center'], (int) $map['zoom'], (int) $map['w'], (int) $map['h']);
                if ($pt['x'] < 0 || $pt['x'] > $map['w'] || $pt['y'] < 0 || $pt['y'] > $map['h']) {
                    continue;
                }
                $projectedComps[] = [
                    'cid' => $cid,
                    'label' => $analysis['labels'][$cid] ?? $c['name'],
                    'address' => $c['address'] ?? '',
                    'svg_x' => $pt['x'],
                    'svg_y' => $pt['y'],
                    'highlight' => $cid === $this->viewCid,
                ];
            }
        }

        return view('livewire.grid-dashboard', [
            'projects' => $projects,
            'project' => $project,
            'built' => $built,
            'activeRun' => $activeRun,
            'analysis' => $analysis,
            'portfolio' => $portfolio,
            'projectedPins' => $projectedPins,
            'projectedComps' => $projectedComps,
            'homePoint' => $homePoint,
            'homeOnPin' => $homeOnPin,
            'selectedPin' => $selectedPin,
        ])->layoutData(['title' => $meta['title'] ?? 'Aspire Local Rank Grids']);
    }

    private function initializeRunSelection(LocalGridService $grids): void
    {
        $project = $this->findCurrentProject($grids);
        if (! $project) {
            return;
        }

        try {
            $built = $grids->buildData($project['meta_path'], fetchMap: false);
        } catch (Throwable) {
            return;
        }

        if (empty($built['all'])) {
            return;
        }

        $activeRun = $this->findActiveRun($built['all']);
        $this->selectedSlug = $activeRun['slug'];
        $this->viewCid = (string) $activeRun['data']['targetCid'];
        $this->selectedPinId = $this->defaultPinId($activeRun['data']);
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $projects
     * @return array<string, mixed>|null
     */
    private function findCurrentProject(LocalGridService $grids, ?array $projects = null): ?array
    {
        $projects ??= $grids->discoverProjects();
        foreach ($projects as $p) {
            if ($p['id'] === $this->projectId) {
                return $p;
            }
        }

        return $projects[0] ?? null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $all
     * @return array<string, mixed>
     */
    private function findActiveRun(array $all): array
    {
        foreach ($all as $item) {
            if ($item['slug'] === $this->selectedSlug) {
                return $item;
            }
        }

        return $all[0];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function defaultPinId(array $data): string
    {
        $targetCid = (string) $data['targetCid'];
        $ranks = [];
        foreach ($data['comps'] as $c) {
            if ((string) $c['cid'] === $targetCid) {
                $ranks = $c['ranks'] ?? [];
                break;
            }
        }

        $best = $data['pins'][0];
        $bestDist = hypot((float) $best['x'], (float) $best['y']);
        $bestRank = (int) ($ranks[$best['id']] ?? 99);

        foreach ($data['pins'] as $p) {
            $dp = hypot((float) $p['x'], (float) $p['y']);
            $rp = (int) ($ranks[$p['id']] ?? 99);
            if ($dp < $bestDist - 1e-9 || (abs($dp - $bestDist) < 1e-9 && $rp < $bestRank)) {
                $best = $p;
                $bestDist = $dp;
                $bestRank = $rp;
            }
        }

        return (string) $best['id'];
    }
}

