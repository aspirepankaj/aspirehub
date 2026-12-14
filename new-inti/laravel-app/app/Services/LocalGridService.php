<?php

namespace App\Services;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

class LocalGridService
{
    public function __construct(
        private readonly DataForSeoService $dfs,
        private readonly GoogleStaticMapService $maps,
    ) {}

    /**
     * Generate the 5x5 (or configured) grid pins around center coordinates.
     *
     * @param  array<string, mixed>  $cfg
     * @return array<int, array<string, mixed>>
     */
    public function makePins(array $cfg): array
    {
        $lat0 = (float) $cfg['center'][0];
        $lng0 = (float) $cfg['center'][1];
        $rows = (int) ($cfg['rows'] ?? 5);
        $cols = (int) ($cfg['cols'] ?? 5);
        $spacing = (float) ($cfg['spacing_mi'] ?? 1.0);

        $dlat = 1.0 / 69.0;
        $dlng = 1.0 / (69.172 * cos(deg2rad($lat0)));

        $pins = [];
        for ($r = 0; $r < $rows; $r++) {
            for ($c = 0; $c < $cols; $c++) {
                $ny = (($rows - 1) / 2.0 - $r) * $spacing;
                $ex = ($c - ($cols - 1) / 2.0) * $spacing;
                $pins[] = [
                    'id' => "r{$r}c{$c}",
                    'row' => $r,
                    'col' => $c,
                    'north_mi' => $ny,
                    'east_mi' => $ex,
                    'lat' => round($lat0 + $ny * $dlat, 7),
                    'lng' => round($lng0 + $ex * $dlng, 7),
                ];
            }
        }

        return $pins;
    }

    /**
     * Post DataForSEO Google Maps tasks for every pin in config.json.
     *
     * @return array{cfg: array<string, mixed>, pins: array<int, array<string, mixed>>, posted: int, total: int, stopped_error: ?string}
     */
    public function scan(string $configPath, ?callable $onLog = null): array
    {
        $absConfig = $this->resolveExistingFile($configPath);
        $rawCfg = $this->readJson($absConfig);

        $cfg = array_merge(config('grids.defaults'), $rawCfg);
        $outDir = dirname($absConfig);
        $pins = $this->makePins($cfg);
        $costPerPin = (float) config('grids.cost_per_pin', 0.0006);
        $delaySeconds = (int) config('grids.post_delay_s', 4);

        if ($onLog) {
            $onLog(sprintf(
                'Posting %d pins for %s / "%s" (about $%.3f)',
                count($pins),
                $cfg['location'] ?? '',
                $cfg['keyword'] ?? '',
                count($pins) * $costPerPin
            ));
        }

        $stoppedError = null;
        foreach ($pins as $idx => &$pin) {
            $taskPayload = [
                'keyword' => $cfg['keyword'],
                'language_code' => 'en',
                'location_coordinate' => sprintf('%s,%s,%s', $pin['lat'], $pin['lng'], $cfg['zoom']),
                'depth' => (int) $cfg['depth'],
                'device' => $cfg['device'],
                'os' => $cfg['os'],
                'search_this_area' => (bool) $cfg['search_this_area'],
                'tag' => $pin['id'],
            ];

            $taskRes = $this->dfs->postMapTask($taskPayload);
            $pin['task_id'] = $taskRes['id'] ?? null;
            $pin['post_status'] = $taskRes['status_code'] ?? null;

            if ((int) ($pin['post_status'] ?? 0) !== 20100) {
                $msg = sprintf(
                    'STOPPED at %s: %s %s',
                    $pin['id'],
                    (string) ($pin['post_status'] ?? 'unknown'),
                    (string) ($taskRes['status_message'] ?? '')
                );
                $stoppedError = $msg;
                if ($onLog) {
                    $onLog($msg);
                    $onLog('Do not retry in a loop. 40201 = account paused for unusual activity; 402xx = balance or rate limits.');
                }
                break;
            }

            if ($onLog) {
                $onLog(sprintf('Posted %d/%d (%s)', $idx + 1, count($pins), $pin['id']));
            }

            if ($delaySeconds > 0 && $idx < count($pins) - 1) {
                sleep($delaySeconds);
            }
        }
        unset($pin);

        $statePath = $outDir . DIRECTORY_SEPARATOR . 'scan_state.json';
        $this->writeJson($statePath, ['cfg' => $cfg, 'pins' => $pins], pretty: true);

        $posted = count(array_filter($pins, static fn (array $p) => (int) ($p['post_status'] ?? 0) === 20100));

        return [
            'cfg' => $cfg,
            'pins' => $pins,
            'posted' => $posted,
            'total' => count($pins),
            'stopped_error' => $stoppedError,
            'state_path' => $statePath,
        ];
    }

    /**
     * Collect finished DataForSEO tasks for a run directory and score report_data.json.
     *
     * @return array<string, mixed>
     */
    public function collect(string $runDir, ?callable $onLog = null): array
    {
        $dir = rtrim($this->resolveExistingDir($runDir), DIRECTORY_SEPARATOR . '/');
        $statePath = $dir . DIRECTORY_SEPARATOR . 'scan_state.json';
        if (! is_file($statePath)) {
            throw new RuntimeException("scan_state.json not found in {$dir}");
        }

        $state = $this->readJson($statePath);
        $cfg = $state['cfg'];

        $cfgFile = $dir . DIRECTORY_SEPARATOR . 'config.json';
        if (is_file($cfgFile)) {
            $overlay = $this->readJson($cfgFile);
            foreach (['category', 'rating', 'votes', 'address', 'location'] as $k) {
                if (array_key_exists($k, $overlay)) {
                    $cfg[$k] = $overlay[$k];
                }
            }
        }

        $pending = [];
        foreach ($state['pins'] as $p) {
            if ((int) ($p['post_status'] ?? 0) === 20100) {
                $pending[$p['id']] = true;
            }
        }

        $raw = [];
        for ($attempt = 0; $attempt < 40; $attempt++) {
            foreach ($state['pins'] as $p) {
                if (! isset($pending[$p['id']])) {
                    continue;
                }
                $g = $this->dfs->getMapTask((string) $p['task_id']);
                if ((int) ($g['status_code'] ?? 0) === 20000) {
                    $raw[$p['id']] = $g;
                    unset($pending[$p['id']]);
                    if ($onLog) {
                        $onLog(sprintf('Collected %s (%d remaining)', $p['id'], count($pending)));
                    }
                }
            }
            if (empty($pending)) {
                break;
            }
            sleep(15);
        }

        if (! empty($pending)) {
            throw new RuntimeException(sprintf('%d pins still not ready; run collect again in a few minutes.', count($pending)));
        }

        $this->writeJson($dir . DIRECTORY_SEPARATOR . 'raw_results.json', $raw);

        $cap = (int) config('grids.cap', 20);
        $n = count($state['pins']);
        $lat0 = (float) $cfg['center'][0];
        $lng0 = (float) $cfg['center'][1];
        $mi = static fn (?float $lat, ?float $lng): array => [
            (($lng ?? $lng0) - $lng0) * cos(deg2rad($lat0)) * 69.172,
            (($lat ?? $lat0) - $lat0) * 69.0,
        ];

        $comp = [];
        $pins = [];

        foreach ($state['pins'] as $p) {
            $res = $raw[$p['id']]['result'][0] ?? [];
            $items = array_values(array_filter(
                $res['items'] ?? [],
                static fn (array $i): bool => ($i['type'] ?? null) === 'maps_search'
            ));

            $top = [];
            foreach (array_slice($items, 0, $cap) as $i) {
                $top[] = [
                    'r' => $i['rank_group'],
                    'n' => $i['title'] ?? null,
                    'd' => $i['domain'] ?? null,
                    'c' => (string) ($i['cid'] ?? ''),
                    's' => $i['rating']['value'] ?? null,
                    'v' => $i['rating']['votes_count'] ?? null,
                    'cat' => $i['category'] ?? null,
                    'a' => $i['address'] ?? null,
                ];
            }

            $pins[] = [
                'id' => $p['id'],
                'row' => $p['row'],
                'col' => $p['col'],
                'lat' => $p['lat'],
                'lng' => $p['lng'],
                'x' => $p['east_mi'],
                'y' => $p['north_mi'],
                'url' => $res['check_url'] ?? null,
                'top' => $top,
                'n_results' => count($items),
            ];

            $seen = [];
            foreach (array_slice($items, 0, $cap) as $i) {
                $cid = (string) ($i['cid'] ?? '');
                if ($cid === '' || isset($seen[$cid])) {
                    continue;
                }
                $seen[$cid] = true;
                if (! isset($comp[$cid])) {
                    $comp[$cid] = ['ranks' => []];
                }
                $comp[$cid]['ranks'][$p['id']] = $i['rank_group'];
                $comp[$cid]['name'] = $i['title'] ?? null;
                $comp[$cid]['domain'] = $i['domain'] ?? null;
                $comp[$cid]['address'] = $i['address'] ?? null;
                $comp[$cid]['category'] = $i['category'] ?? null;
                $comp[$cid]['rating'] = $i['rating']['value'] ?? null;
                $comp[$cid]['votes'] = $i['rating']['votes_count'] ?? null;
                $comp[$cid]['lat'] = $i['latitude'] ?? null;
                $comp[$cid]['lng'] = $i['longitude'] ?? null;
            }
        }

        $targetCid = (string) $cfg['target_cid'];
        if (! isset($comp[$targetCid])) {
            $comp[$targetCid] = ['ranks' => []];
        }
        if (! isset($comp[$targetCid]['name'])) {
            $comp[$targetCid]['name'] = $cfg['client'];
            $comp[$targetCid]['domain'] = $cfg['target_domain'] ?? null;
            $comp[$targetCid]['address'] = $cfg['address'];
            $comp[$targetCid]['category'] = $cfg['category'] ?? null;
            $comp[$targetCid]['rating'] = $cfg['rating'] ?? null;
            $comp[$targetCid]['votes'] = $cfg['votes'] ?? null;
            $comp[$targetCid]['lat'] = $lat0;
            $comp[$targetCid]['lng'] = $lng0;

            foreach ($state['pins'] as $p) {
                foreach ($raw[$p['id']]['result'][0]['items'] ?? [] as $i) {
                    if ((string) ($i['cid'] ?? '') === $targetCid) {
                        $comp[$targetCid]['name'] = $i['title'] ?? $comp[$targetCid]['name'];
                        $comp[$targetCid]['category'] = $i['category'] ?? $comp[$targetCid]['category'];
                        $comp[$targetCid]['rating'] = $i['rating']['value'] ?? $comp[$targetCid]['rating'];
                        $comp[$targetCid]['votes'] = $i['rating']['votes_count'] ?? $comp[$targetCid]['votes'];
                        $comp[$targetCid]['lat'] = $i['latitude'] ?? $comp[$targetCid]['lat'];
                        $comp[$targetCid]['lng'] = $i['longitude'] ?? $comp[$targetCid]['lng'];
                        break;
                    }
                }
            }
        }

        $comps = [];
        foreach ($comp as $cid => $c) {
            if (! isset($c['name'])) {
                continue;
            }
            [$x, $y] = $mi(
                isset($c['lat']) ? (float) $c['lat'] : null,
                isset($c['lng']) ? (float) $c['lng'] : null
            );
            $m = $this->computeMetrics($c['ranks'], $n, $cap);
            $comps[] = array_merge(
                ['cid' => (string) $cid],
                $c,
                $m,
                [
                    'x' => round($x, 3),
                    'y' => round($y, 3),
                    'dist' => round(hypot($x, $y), 2),
                    'target' => (string) $cid === $targetCid,
                ]
            );
        }

        usort($comps, static fn (array $a, array $b): int => $a['atrp'] <=> $b['atrp']);

        $tc = null;
        foreach ($comps as $c) {
            if ($c['target']) {
                $tc = $c;
                break;
            }
        }
        if ($tc === null) {
            throw new RuntimeException("Target CID {$targetCid} missing from scored competitors.");
        }

        $top12 = array_slice($comps, 0, 12);
        $inTop12 = false;
        foreach ($top12 as $c) {
            if ($c['target']) {
                $inTop12 = true;
                break;
            }
        }
        $comps = $inTop12 ? $top12 : array_merge(array_slice($comps, 0, 11), [$tc]);

        $deep = [];
        foreach ($state['pins'] as $p) {
            $foundRank = null;
            foreach ($raw[$p['id']]['result'][0]['items'] ?? [] as $i) {
                if (($i['type'] ?? null) === 'maps_search' && (string) ($i['cid'] ?? '') === $targetCid) {
                    $foundRank = $i['rank_group'];
                    break;
                }
            }
            $deep[$p['id']] = $foundRank;
        }

        $firstPinId = $state['pins'][0]['id'];
        $out = [
            'client' => $cfg['client'],
            'location' => $cfg['location'],
            'address' => $cfg['address'],
            'keyword' => $cfg['keyword'],
            'scanned' => $raw[$firstPinId]['result'][0]['datetime'] ?? null,
            'spacing' => $cfg['spacing_mi'],
            'cols' => $cfg['cols'],
            'rows' => $cfg['rows'],
            'zoom' => $cfg['zoom'],
            'device' => $cfg['device'],
            'targetCid' => $targetCid,
            'center' => $cfg['center'],
            'pins' => $pins,
            'comps' => $comps,
            'metrics' => $this->computeMetrics($tc['ranks'], $n, $cap),
            'deep' => $deep,
        ];

        $this->writeJson($dir . DIRECTORY_SEPARATOR . 'report_data.json', $out);

        // Self-check: center pin must sit on listing coordinates
        $midRow = intdiv((int) $cfg['rows'] - 1, 2);
        $midCol = intdiv((int) $cfg['cols'] - 1, 2);
        $centerPin = null;
        foreach ($state['pins'] as $p) {
            if ((int) $p['row'] === $midRow && (int) $p['col'] === $midCol) {
                $centerPin = $p;
                break;
            }
        }
        $centerOnListing = $centerPin !== null
            && abs((float) $centerPin['lat'] - $lat0) < 1e-6
            && abs((float) $centerPin['lng'] - $lng0) < 1e-6;

        return [
            'report' => $out,
            'center_on_listing' => $centerOnListing,
            'report_path' => $dir . DIRECTORY_SEPARATOR . 'report_data.json',
        ];
    }

    /**
     * @param  array<string, int>  $ranks
     * @return array{found: int, arp: ?float, atrp: float, solv: float, top1: int}
     */
    public function computeMetrics(array $ranks, int $totalPins, int $cap = 20): array
    {
        $f = array_values(array_filter($ranks, static fn ($r): bool => $r <= $cap));
        $found = count($f);
        $top3 = count(array_filter($f, static fn ($r): bool => $r <= 3));
        $top1 = count(array_filter($f, static fn ($r): bool => $r === 1));

        return [
            'found' => $found,
            'arp' => $found > 0 ? round(array_sum($f) / $found, 2) : null,
            'atrp' => $totalPins > 0 ? round((array_sum($f) + ($totalPins - $found) * ($cap + 1)) / $totalPins, 2) : 0.0,
            'solv' => $totalPins > 0 ? round(100.0 * $top3 / $totalPins, 1) : 0.0,
            'top1' => $top1,
        ];
    }

    /**
     * Load meta.json and all run report_data.json payloads for dashboard rendering or export.
     *
     * @return array{meta: array<string, mixed>, base_dir: string, all: array<int, array<string, mixed>>}
     */
    public function buildData(string $metaPath, bool $fetchMap = true): array
    {
        $absMeta = $this->resolveExistingFile($metaPath);
        $meta = $this->readJson($absMeta);
        $base = dirname($absMeta);
        $all = [];

        foreach ($meta['runs'] ?? [] as $slug) {
            $runDir = $base . DIRECTORY_SEPARATOR . $slug;
            $reportFile = $runDir . DIRECTORY_SEPARATOR . 'report_data.json';
            if (! is_file($reportFile)) {
                continue;
            }
            $d = $this->readJson($reportFile);
            $d['note'] = $meta['notes'][$slug] ?? null;

            $mapSrc = $this->maps->getMapDataUri($runDir, $d['center'], $fetchMap);

            $all[] = [
                'slug' => $slug,
                'data' => $d,
                'map' => [
                    'center' => $d['center'],
                    'zoom' => (int) config('grids.map.zoom', 13),
                    'w' => (int) config('grids.map.width', 640),
                    'h' => (int) config('grids.map.height', 640),
                    'src' => $mapSrc ?? '',
                ],
            ];
        }

        if (($meta['view_by'] ?? 'location') !== 'keyword') {
            usort($all, static fn (array $a, array $b): int => strcmp((string) ($a['data']['location'] ?? ''), (string) ($b['data']['location'] ?? '')));
        }

        return [
            'meta' => $meta,
            'base_dir' => $base,
            'all' => $all,
        ];
    }

    /**
     * Build a standalone single-file HTML dashboard matching aspire_grid_template.html.
     *
     * @return array{path: string, bytes: int}
     */
    public function buildStandaloneHtml(string $metaPath, string $outputPath): array
    {
        $built = $this->buildData($metaPath, fetchMap: true);
        $html = $this->renderStandaloneHtmlString($built['meta'], $built['all']);

        $outDir = dirname($outputPath);
        if ($outDir !== '' && $outDir !== '.' && ! is_dir($outDir)) {
            mkdir($outDir, 0775, true);
        }

        file_put_contents($outputPath, $html);

        return [
            'path' => realpath($outputPath) ?: $outputPath,
            'bytes' => strlen($html),
        ];
    }

    /**
     * Render standalone HTML string using the Aspire template Blade view.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<int, array<string, mixed>>  $all
     */
    public function renderStandaloneHtmlString(array $meta, array $all): string
    {
        $logoPath = (string) config('grids.logo_path');
        $logoUri = is_file($logoPath)
            ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoPath))
            : '';

        return view('exports.standalone-dashboard', [
            'title' => $meta['title'] ?? 'Local Rank Grids',
            'region' => $meta['region'] ?? '',
            'full' => $meta['full'] ?? '',
            'short' => $meta['short'] ?? '',
            'site' => $meta['site'] ?? 'location',
            'viewBy' => $meta['view_by'] ?? 'location',
            'logoUri' => $logoUri,
            'allJson' => json_encode($all, JSON_UNESCAPED_SLASHES),
        ])->render();
    }

    /**
     * Generate CSV rows for pins, locations, and competitors.
     *
     * @return array{pins: array<int, array<string, mixed>>, locations: array<int, array<string, mixed>>, competitors: array<int, array<string, mixed>>}
     */
    public function generateCsvRows(string $metaPath): array
    {
        $absMeta = $this->resolveExistingFile($metaPath);
        $meta = $this->readJson($absMeta);
        $base = dirname($absMeta);

        $pinsRows = [];
        $locRows = [];
        $compRows = [];

        foreach ($meta['runs'] ?? [] as $slug) {
            $reportFile = $base . DIRECTORY_SEPARATOR . $slug . DIRECTORY_SEPARATOR . 'report_data.json';
            if (! is_file($reportFile)) {
                continue;
            }
            $d = $this->readJson($reportFile);
            $n = count($d['pins']);
            $tc = null;
            foreach ($d['comps'] as $c) {
                if ((string) $c['cid'] === (string) $d['targetCid']) {
                    $tc = $c;
                    break;
                }
            }
            $date = substr((string) ($d['scanned'] ?? ''), 0, 10);

            foreach ($d['pins'] as $p) {
                $r = $tc['ranks'][$p['id']] ?? null;
                $pinsRows[] = [
                    'client' => $d['client'],
                    'location' => $d['location'],
                    'keyword' => $d['keyword'],
                    'scan_date' => $date,
                    'pin' => $p['id'],
                    'row' => $p['row'],
                    'col' => $p['col'],
                    'lat' => $p['lat'],
                    'lng' => $p['lng'],
                    'miles_north' => $p['y'],
                    'miles_east' => $p['x'],
                    'rank' => $r !== null ? $r : '',
                    'rank_top100' => $d['deep'][$p['id']] ?? '',
                    'pin_leader' => $p['top'][0]['n'] ?? '',
                ];
            }

            $m = $d['metrics'];
            $locRows[] = [
                'client' => $d['client'],
                'location' => $d['location'],
                'address' => $d['address'],
                'keyword' => $d['keyword'],
                'scan_date' => $date,
                'pins' => $n,
                'avg_rank' => $m['atrp'],
                'pins_in_3pack' => (int) round($m['solv'] * $n / 100),
                'pins_rank_1' => $m['top1'],
                'pins_in_top20' => $m['found'],
                'grid_leader' => $d['comps'][0]['name'] ?? '',
                'listing_cid' => $d['targetCid'],
            ];

            foreach ($d['comps'] as $c) {
                $compRows[] = [
                    'client' => $d['client'],
                    'location' => $d['location'],
                    'keyword' => $d['keyword'],
                    'scan_date' => $date,
                    'business' => $c['name'],
                    'is_client' => ((string) $c['cid'] === (string) $d['targetCid']) ? 'True' : 'False',
                    'address' => $c['address'] ?? '',
                    'category' => $c['category'] ?? '',
                    'avg_rank' => $c['atrp'],
                    'pins_in_3pack' => (int) round($c['solv'] * $n / 100),
                    'pins_rank_1' => $c['top1'],
                    'rating' => $c['rating'] ?? '',
                    'reviews' => $c['votes'] ?? '',
                    'miles_from_client' => $c['dist'],
                ];
            }
        }

        return [
            'pins' => $pinsRows,
            'locations' => $locRows,
            'competitors' => $compRows,
        ];
    }

    /**
     * @return array<string, array{path: string, rows: int}>
     */
    public function exportCsv(string $metaPath, string $outputFolder): array
    {
        if (! is_dir($outputFolder)) {
            mkdir($outputFolder, 0775, true);
        }

        $datasets = $this->generateCsvRows($metaPath);
        $written = [];

        foreach ($datasets as $name => $rows) {
            $path = rtrim($outputFolder, DIRECTORY_SEPARATOR . '/') . DIRECTORY_SEPARATOR . "{$name}.csv";
            $fp = fopen($path, 'wb');
            if ($fp === false) {
                throw new RuntimeException("Unable to open {$path} for writing.");
            }
            if (! empty($rows)) {
                fputcsv($fp, array_keys($rows[0]));
                foreach ($rows as $row) {
                    fputcsv($fp, array_values($row));
                }
            }
            fclose($fp);
            $written[$name] = ['path' => $path, 'rows' => count($rows)];
        }

        return $written;
    }

    public function csvString(string $metaPath, string $dataset): string
    {
        $datasets = $this->generateCsvRows($metaPath);
        $rows = $datasets[$dataset] ?? [];
        if (empty($rows)) {
            return '';
        }

        $fp = fopen('php://temp', 'r+b');
        fputcsv($fp, array_keys($rows[0]));
        foreach ($rows as $row) {
            fputcsv($fp, array_values($row));
        }
        rewind($fp);
        $csv = stream_get_contents($fp) ?: '';
        fclose($fp);

        return $csv;
    }

    /**
     * Discover all meta.json projects stored on disk (no database).
     *
     * @return array<int, array<string, mixed>>
     */
    public function discoverProjects(): array
    {
        $root = (string) config('grids.storage_root');
        if (! is_dir($root)) {
            return [];
        }

        $projects = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
        foreach ($it as $file) {
            if ($file->isFile() && $file->getFilename() === 'meta.json') {
                $metaPath = $file->getPathname();
                try {
                    $meta = $this->readJson($metaPath);
                } catch (RuntimeException) {
                    continue;
                }

                $base = dirname($metaPath);
                $rel = ltrim(str_replace(['\\', str_replace('\\', '/', $root)], ['/', ''], str_replace('\\', '/', $base)), '/');
                $readyRuns = 0;
                foreach ($meta['runs'] ?? [] as $slug) {
                    if (is_file($base . DIRECTORY_SEPARATOR . $slug . DIRECTORY_SEPARATOR . 'report_data.json')) {
                        $readyRuns++;
                    }
                }

                $projects[] = [
                    'id' => $rel,
                    'meta_path' => $metaPath,
                    'base_dir' => $base,
                    'title' => $meta['title'] ?? basename($base),
                    'region' => $meta['region'] ?? '',
                    'full' => $meta['full'] ?? '',
                    'short' => $meta['short'] ?? '',
                    'view_by' => $meta['view_by'] ?? 'location',
                    'total_runs' => count($meta['runs'] ?? []),
                    'ready_runs' => $readyRuns,
                ];
            }
        }

        usort($projects, static fn (array $a, array $b): int => strcmp($b['id'], $a['id']));

        return $projects;
    }

    /**
     * Project lat/lng onto SVG coordinates using Web Mercator at the map's zoom/center.
     *
     * @param  array{0: float, 1: float}  $center
     * @return array{x: float, y: float}
     */
    public function projectPoint(float $lat, float $lng, array $center, int $zoom = 13, int $w = 640, int $h = 640): array
    {
        $tile = 256.0 * (2 ** $zoom);
        $wx = static fn (float $ln): float => ($ln + 180.0) / 360.0 * $tile;
        $wy = static function (float $la) use ($tile): float {
            $s = sin($la * M_PI / 180.0);

            return (0.5 - log((1.0 + $s) / (1.0 - $s)) / (4.0 * M_PI)) * $tile;
        };

        $cx0 = $wx((float) $center[1]);
        $cy0 = $wy((float) $center[0]);

        return [
            'x' => round($w / 2.0 + ($wx($lng) - $cx0), 2),
            'y' => round($h / 2.0 + ($wy($lat) - $cy0), 2),
        ];
    }

    /**
     * Compute the 3 findings cards, competitor labels, and sibling flags matching aspire_grid_template.html.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function analyzeRun(array $data, string $short, string $site): array
    {
        $targetCid = (string) $data['targetCid'];
        $comps = $data['comps'];
        $pins = $data['pins'];
        $n = count($pins);
        $byCid = [];
        foreach ($comps as $c) {
            $byCid[(string) $c['cid']] = $c;
        }
        $target = $byCid[$targetCid];

        $shortName = static fn (string $s): string => (string) preg_replace(
            ['/\s+-\s+ABA Therapy.*$/i', '/\s+\|.*$/'],
            '',
            $s
        );
        $cityOf = static function (?string $addr): string {
            $parts = explode(',', (string) $addr);
            if (count($parts) < 2) {
                return '';
            }

            return trim($parts[count($parts) - 2]);
        };

        $seen = [];
        $dup = [];
        foreach ($comps as $c) {
            $k = $shortName((string) $c['name']);
            if (isset($seen[$k])) {
                $dup[$k] = true;
            }
            $seen[$k] = true;
        }

        $label = static function (array $c) use ($shortName, $cityOf, $dup): string {
            $k = $shortName((string) $c['name']);

            return isset($dup[$k]) ? "{$k} ({$cityOf($c['address'] ?? '')})" : $k;
        };

        $nameFor = static function (?string $cid, ?string $raw, ?string $addr) use ($byCid, $label, $shortName, $cityOf, $dup): string {
            $cid = (string) $cid;
            if (isset($byCid[$cid])) {
                return $label($byCid[$cid]);
            }
            $k = $shortName((string) $raw);

            return isset($dup[$k]) ? "{$k} ({$cityOf($addr)})" : $k;
        };

        $dom = static fn (?string $s): string => strtolower((string) preg_replace('/^www\./i', '', (string) $s));
        $isSib = static fn (array $c): bool => (string) $c['cid'] !== $targetCid
            && ! empty($c['domain'])
            && ! empty($target['domain'])
            && $dom($c['domain']) === $dom($target['domain']);

        $ext = array_values(array_filter($comps, static fn (array $c): bool => ! $isSib($c)));
        $leader = $ext[0] ?? $target;
        $rival = ((string) $leader['cid'] === $targetCid) ? ($ext[1] ?? $leader) : $leader;

        $labels = [];
        $siblings = [];
        foreach ($comps as $c) {
            $cid = (string) $c['cid'];
            $labels[$cid] = $cid === $targetCid ? $short : $label($c);
            $siblings[$cid] = $isSib($c);
        }

        // Findings calculation
        $rk = static fn (array $p): int => (int) ($target['ranks'][$p['id']] ?? 21);
        $avg = static fn (array $arr): float => count($arr) ? array_sum($arr) / count($arr) : 0.0;

        $rows = (int) $data['rows'];
        $cols = (int) $data['cols'];
        $mid = intdiv($cols - 1, 2);

        $edges = [
            'north' => array_values(array_filter($pins, static fn (array $p): bool => (int) $p['row'] === 0)),
            'south' => array_values(array_filter($pins, static fn (array $p): bool => (int) $p['row'] === $rows - 1)),
            'west' => array_values(array_filter($pins, static fn (array $p): bool => (int) $p['col'] === 0)),
            'east' => array_values(array_filter($pins, static fn (array $p): bool => (int) $p['col'] === $cols - 1)),
        ];
        $inner = array_values(array_filter(
            $pins,
            static fn (array $p): bool => $p['row'] > 0 && $p['row'] < $rows - 1 && $p['col'] > 0 && $p['col'] < $cols - 1
        ));

        $ea = [];
        foreach ($edges as $k => $v) {
            $ea[$k] = $avg(array_map($rk, $v));
        }
        $order = array_keys($ea);
        usort($order, static fn (string $a, string $b): int => $ea[$b] <=> $ea[$a]);
        $pair = array_slice($order, 0, 2);
        $diag = match (true) {
            in_array('south', $pair, true) && in_array('west', $pair, true) => 'southwest',
            in_array('south', $pair, true) && in_array('east', $pair, true) => 'southeast',
            in_array('north', $pair, true) && in_array('west', $pair, true) => 'northwest',
            in_array('north', $pair, true) && in_array('east', $pair, true) => 'northeast',
            default => $order[0],
        };

        $centerPin = null;
        foreach ($pins as $p) {
            if ((int) $p['row'] === $mid && (int) $p['col'] === $mid) {
                $centerPin = $p;
                break;
            }
        }
        $centerRank = $centerPin ? $rk($centerPin) : 21;
        $maxR = max(array_map($rk, $pins));

        $others = array_values(array_filter(
            $comps,
            static fn (array $c): bool => (string) $c['cid'] !== $targetCid && ! $isSib($c)
        ));
        usort($others, static fn (array $a, array $b): int => $a['dist'] <=> $b['dist']);
        $closest = $others[0] ?? null;

        $m = $data['metrics'];
        $deep = $data['deep'] ?? [];

        if ((int) $m['found'] === 0) {
            $anyDeep = array_values(array_filter($deep, static fn ($v): bool => $v !== null));
            $f1h = 'Not in the top 20 at any pin';
            $f1 = "This listing doesn't appear in Google's top 20 for \"{$data['keyword']}\" at any of the {$n} pins, including the pin on its own address.";
            $f1 .= count($anyDeep)
                ? sprintf(' It shows up further down at %d pins (best #%d).', count($anyDeep), min($anyDeep))
                : " It isn't in the top 100 at any pin either.";

            $rc = array_map(static fn (array $p): int => (int) ($p['n_results'] ?? 0), $pins);
            $lo = min($rc);
            $hi = max($rc);
            if ($hi < 20) {
                $rangeTxt = $lo === $hi ? (string) $lo : "{$lo} to {$hi}";
                $plural = $hi === 1 ? '' : 'es';
                $f1 .= " Google returned only {$rangeTxt} business{$plural} per pin for this search, so the field is small.";
            }
        } elseif ($maxR === 1) {
            $f1h = '#1 at every pin';
            $radius = (($cols - 1) / 2) * (float) $data['spacing'];
            $f1 = "{$short} is the first Maps result at all {$n} pins, out to {$radius} miles in every direction.";
            if ($closest) {
                $f1 .= sprintf(' The closest competing listing in these results is %.1f miles away.', (float) $closest['dist']);
            }
        } elseif ($maxR <= 3) {
            $f1h = 'In the 3-pack at every pin';
            $non1 = count(array_filter($pins, static fn (array $p): bool => $rk($p) > 1));
            $f1 = sprintf(
                "%s ranks #1 at %d of %d pins and never drops below #%d. The pins where it isn't #1 are on the %s edge (average #%.1f).",
                $short,
                $n - $non1,
                $n,
                $maxR,
                $order[0],
                $ea[$order[0]]
            );
        } else {
            $f1h = "Strongest near the {$site}, weakest to the {$diag}";
            $edgeTxt = implode(', ', array_map(static fn (string $k): string => sprintf('%s #%.1f', $k, $ea[$k]), $order));
            $worst = array_values(array_filter($pins, static fn (array $p): bool => $rk($p) >= min(10, $maxR)));
            usort($worst, static fn (array $a, array $b): int => $rk($b) <=> $rk($a));
            $worst = array_slice($worst, 0, 5);
            $far = true;
            foreach ($worst as $p) {
                if (hypot((float) $p['x'], (float) $p['y']) < 2.0 - 1e-6) {
                    $far = false;
                    break;
                }
            }
            $f1 = sprintf(
                '%s ranks #%d at the %s and averages #%.1f across the inner ring of pins. By outer edge, averages are %s.',
                $short,
                $centerRank,
                $site,
                $avg(array_map($rk, $inner)),
                $edgeTxt
            );
            if (! empty($worst)) {
                $worstList = implode(', #', array_map($rk, $worst));
                $where = $far ? 'all 2 or more miles out' : 'mostly toward the edges';
                $f1 .= " Its weakest pins (#{$worstList}) are {$where}.";
            }
        }

        $near = array_values(array_filter($others, static fn (array $c): bool => (float) $c['dist'] <= 0.55));
        $words = ['No', 'One', 'Two', 'Three', 'Four', 'Five', 'Six'];
        $nearWord = $words[count($near)] ?? (string) count($near);
        $f2h = $nearWord . ' competitor' . (count($near) === 1 ? '' : 's') . ' within about a half mile';
        if (! empty($near)) {
            $f2 = implode(', ', array_map(static function (array $c) use ($label): string {
                $d = (float) $c['dist'];

                return $label($c) . ' (' . ($d < 0.1 ? 'across the street' : sprintf('%.1f mi', $d)) . ')';
            }, $near)) . '.';
        } elseif ($closest) {
            $f2 = sprintf('The closest competing listing in these results is %s, %.1f miles away.', $label($closest), (float) $closest['dist']);
        } else {
            $f2 = '';
        }
        $f2 .= sprintf(
            " %s makes the 3-pack at %d pins to %s's %d.",
            $label($rival),
            (int) round((float) $rival['solv'] * $n / 100),
            $short,
            (int) round((float) $target['solv'] * $n / 100)
        );

        $tv = (int) ($target['votes'] ?? 0);
        $rvn = (int) ($rival['votes'] ?? 0);
        $rvTxt = static fn (array $c): string => ! empty($c['votes']) ? "{$c['votes']} reviews" : 'no reviews';

        if ((int) $m['found'] === 0) {
            $cats = [];
            foreach ($comps as $c) {
                if ((string) $c['cid'] !== $targetCid && ! empty($c['category'])) {
                    $cats[$c['category']] = ($cats[$c['category']] ?? 0) + 1;
                }
            }
            arsort($cats);
            $topCats = array_slice(array_keys($cats), 0, 2);
            $f3h = 'Not matched to this search';
            $f3 = "This isn't a ranking gap. Google isn't returning the listing for \"{$data['keyword']}\" at all"
                . (! empty($target['votes']) ? ", even with {$target['votes']} reviews" : '') . '.';
            if (! empty($target['category'])) {
                $f3 .= " The listing's primary category is {$target['category']}"
                    . (! empty($topCats) ? '; the businesses that do appear are mostly ' . implode(' or ', $topCats) . '.' : '.');
            }
            $f3 .= " Adding this service to the Google listing, mentioning it in the listing description, and linking it to a dedicated service page are the usual first steps. The scan can't confirm which of these Google is missing.";
        } elseif ((string) $leader['cid'] === $targetCid) {
            $gap = (float) $rival['atrp'] - (float) $target['atrp'];
            $f3h = $gap < 0.75 ? 'A narrow lead' : 'A clear lead';
            $f3 = sprintf('%s leads the grid (average #%.2f vs #%.2f for %s).', $short, (float) $target['atrp'], (float) $rival['atrp'], $label($rival));
            $f3 .= $tv < $rvn
                ? " It does so with {$tv} Google reviews to {$rvn} for {$label($rival)}. The scan can't show what drives rankings, but the review gap is the most visible difference between the two listings and the most direct thing {$short} can change."
                : " It also has more Google reviews ({$tv} vs {$rvTxt($rival)}), so reviews aren't an obvious weak spot here.";
        } else {
            $f3h = "{$label($rival)} leads this grid";
            $f3 = sprintf("%s averages #%.2f to %s's #%.2f.", $label($rival), (float) $rival['atrp'], $short, (float) $target['atrp']);
            if ($tv < $rvn) {
                $f3 .= " {$short} has {$tv} Google reviews to its {$rvn}. The scan can't prove reviews cause the gap, but review count is the most visible difference between the two listings.";
            } else {
                $f3 .= " {$short} has as many or more reviews ({$tv} vs {$rvn}), so review count doesn't explain the gap.";
                $f3 .= ((float) $rival['dist'] < 0.5)
                    ? sprintf(' The leader is only %.1f miles away, so the two listings compete for the same searchers. Comparing primary category, listing name and the website page each listing links to is the next step.', (float) $rival['dist'])
                    : ' Comparing primary category, listing name and the website page each listing links to is the next step.';
            }
        }

        return [
            'byCid' => $byCid,
            'target' => $target,
            'leader' => $leader,
            'rival' => $rival,
            'labels' => $labels,
            'siblings' => $siblings,
            'nameFor' => $nameFor,
            'findings' => [
                ['tag' => 'data', 'tag_label' => 'From the scan', 'title' => $f1h, 'body' => $f1],
                ['tag' => 'data', 'tag_label' => 'From the scan', 'title' => $f2h, 'body' => $f2],
                ['tag' => 'read', 'tag_label' => 'Interpretation', 'title' => $f3h, 'body' => $f3],
            ],
        ];
    }

    public static function rankColor(?int $rank): string
    {
        if ($rank === null || $rank > 20) {
            return 'var(--r-none)';
        }
        if ($rank <= 3) {
            return 'var(--r-top)';
        }
        if ($rank <= 10) {
            return 'var(--r-mid)';
        }

        return 'var(--r-low)';
    }

    public static function kwLabel(string $keyword): string
    {
        $upper = (string) preg_replace_callback(
            '/\b(sibo|eboo|aba|iv)\b/i',
            static fn (array $m): string => strtoupper($m[0]),
            $keyword
        );

        return ucfirst($upper);
    }

    private function resolveExistingFile(string $path): string
    {
        $candidates = [
            $path,
            base_path($path),
            base_path('..' . DIRECTORY_SEPARATOR . $path),
            rtrim((string) config('grids.storage_root'), DIRECTORY_SEPARATOR . '/') . DIRECTORY_SEPARATOR . $path,
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return realpath($candidate) ?: $candidate;
            }
        }

        throw new RuntimeException("File not found: {$path}");
    }

    private function resolveExistingDir(string $path): string
    {
        $candidates = [
            $path,
            base_path($path),
            base_path('..' . DIRECTORY_SEPARATOR . $path),
            rtrim((string) config('grids.storage_root'), DIRECTORY_SEPARATOR . '/') . DIRECTORY_SEPARATOR . $path,
        ];

        foreach ($candidates as $candidate) {
            if (is_dir($candidate)) {
                return realpath($candidate) ?: $candidate;
            }
        }

        throw new RuntimeException("Directory not found: {$path}");
    }

    /**
     * @return array<string, mixed>
     */
    private function readJson(string $path): array
    {
        $raw = file_get_contents($path);
        if ($raw === false) {
            throw new RuntimeException("Unable to read {$path}");
        }
        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            throw new RuntimeException("Invalid JSON in {$path}");
        }

        return $decoded;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function writeJson(string $path, array $data, bool $pretty = false): void
    {
        $flags = JSON_UNESCAPED_SLASHES | ($pretty ? JSON_PRETTY_PRINT : 0);
        file_put_contents($path, (string) json_encode($data, $flags));
    }
}
