<?php

namespace App\Services\LocalGrid;

use App\Modules\CRM\LocalGrid\Models\LocalGridConfig;
use App\Modules\CRM\LocalGrid\Models\LocalGridRun;
use Illuminate\Support\Facades\File;
use RuntimeException;

class LocalGridScannerService
{
    public const CAP = 20;

    /**
     * Generate the rows x cols grid pins around the config center coordinates.
     *
     * @return array<int, array<string, mixed>>
     */
    public function makePins(LocalGridConfig $config): array
    {
        $lat0 = (float) $config->center_lat;
        $lng0 = (float) $config->center_lng;
        $rows = max(1, (int) ($config->rows ?: 5));
        $cols = max(1, (int) ($config->cols ?: 5));
        $spacing = max(0.1, (float) ($config->spacing_mi ?: 1.0));

        $dlat = 1.0 / 69.0;
        $dlng = 1.0 / (69.172 * max(0.01, cos(deg2rad($lat0))));

        $pins = [];
        for ($r = 0; $r < $rows; $r++) {
            for ($c = 0; $c < $cols; $c++) {
                $ny = (($rows - 1) / 2.0 - $r) * $spacing;
                $ex = ($c - ($cols - 1) / 2.0) * $spacing;
                $pins[] = [
                    'id' => "r{$r}c{$c}",
                    'row' => $r,
                    'col' => $c,
                    'north_mi' => round($ny, 3),
                    'east_mi' => round($ex, 3),
                    'lat' => round($lat0 + $ny * $dlat, 7),
                    'lng' => round($lng0 + $ex * $dlng, 7),
                ];
            }
        }

        return $pins;
    }

    /**
     * Choose a Google Static Map zoom level that fits the grid span inside 640x640.
     */
    public function chooseMapZoom(LocalGridConfig $config): int
    {
        $spanMi = max(1, (int) $config->cols - 1) * (float) $config->spacing_mi;
        if ($spanMi <= 2.5) {
            return 14;
        }
        if ($spanMi <= 6.0) {
            return 13;
        }
        if ($spanMi <= 12.0) {
            return 12;
        }

        return 11;
    }

    /**
     * Project lat/lng onto a 640x640 Mercator static map canvas.
     *
     * @return array{x: float, y: float}
     */
    public function projectPoint(float $lat, float $lng, float $centerLat, float $centerLng, int $zoom = 13, int $w = 640, int $h = 640): array
    {
        $tile = 256.0 * (2 ** $zoom);
        $wx = static fn (float $ln): float => ($ln + 180.0) / 360.0 * $tile;
        $wy = static function (float $la) use ($tile): float {
            $s = sin($la * M_PI / 180.0);

            return (0.5 - log((1.0 + $s) / (1.0 - $s)) / (4.0 * M_PI)) * $tile;
        };

        $cx0 = $wx($centerLng);
        $cy0 = $wy($centerLat);

        return [
            'x' => round($w / 2.0 + ($wx($lng) - $cx0), 2),
            'y' => round($h / 2.0 + ($wy($lat) - $cy0), 2),
        ];
    }

    /**
     * Compute ARP, ATRP, SoLV%, Found, Top 1, and Top 3 metrics from pin ranks.
     *
     * @param  array<string, int>  $ranks
     * @return array{found: int, arp: ?float, atrp: float, solv: float, top1: int, top3: int}
     */
    public function computeMetrics(array $ranks, int $totalPins, int $cap = self::CAP): array
    {
        $foundRanks = array_values(array_filter($ranks, static fn ($r): bool => (int) $r >= 1 && (int) $r <= $cap));
        $found = count($foundRanks);
        $top3 = count(array_filter($foundRanks, static fn ($r): bool => (int) $r <= 3));
        $top1 = count(array_filter($foundRanks, static fn ($r): bool => (int) $r === 1));

        return [
            'found' => $found,
            'arp' => $found > 0 ? round(array_sum($foundRanks) / $found, 2) : null,
            'atrp' => $totalPins > 0 ? round((array_sum($foundRanks) + ($totalPins - $found) * ($cap + 1)) / $totalPins, 2) : 0.0,
            'solv' => $totalPins > 0 ? round(100.0 * $top3 / $totalPins, 1) : 0.0,
            'top1' => $top1,
            'top3' => $top3,
        ];
    }

    /**
     * Post DataForSEO Google Maps tasks for every pin in the grid config in a single batch.
     */
    public function postTasks(LocalGridConfig $config, LocalGridRun $run, int $delayMs = 0): LocalGridRun
    {
        $dfs = DataForSeoClient::forWebsite($config->website_id);
        $pins = $this->makePins($config);

        $run->update([
            'status' => 'posting',
            'total_pins' => count($pins),
            'posted_pins' => 0,
            'error_message' => null,
            'started_at' => $run->started_at ?? now(),
        ]);

        $taskMap = $run->task_ids ?? [];
        $pendingPayloads = [];
        $pendingPins = [];
        $posted = 0;

        foreach ($pins as $pin) {
            if (!empty($taskMap[$pin['id']]['task_id'])) {
                $posted++;
                continue;
            }

            $pendingPins[] = $pin;
            $pendingPayloads[] = [
                'keyword' => $config->keyword,
                'language_code' => 'en',
                'location_coordinate' => sprintf('%s,%s,%dz', $pin['lat'], $pin['lng'], (int) $config->zoom),
                'depth' => (int) ($config->depth ?: 100),
                'device' => $config->device ?: 'mobile',
                'os' => $config->os ?: 'android',
                'search_this_area' => (bool) $config->search_this_area,
                'tag' => $pin['id'],
            ];
        }

        if (!empty($pendingPayloads)) {
            $tasks = $dfs->postMapTasksBatch($pendingPayloads);

            foreach ($pendingPins as $idx => $pin) {
                $taskRes = $tasks[$idx] ?? [];
                $status = (int) ($taskRes['status_code'] ?? 0);
                if ($status !== 20100 || empty($taskRes['id'])) {
                    $msg = sprintf(
                        'DataForSEO task_post failed at %s (%s): %s',
                        $pin['id'],
                        (string) ($status ?: 'unknown'),
                        (string) ($taskRes['status_message'] ?? 'Unknown error')
                    );
                    $run->update([
                        'status' => 'failed',
                        'task_ids' => $taskMap,
                        'posted_pins' => $posted,
                        'error_message' => $msg,
                    ]);
                    throw new RuntimeException($msg);
                }

                $taskMap[$pin['id']] = [
                    'task_id' => $taskRes['id'],
                    'pin' => $pin,
                ];
                $posted++;
            }
        }

        $run->update([
            'status' => 'collecting',
            'task_ids' => $taskMap,
            'posted_pins' => $posted,
        ]);

        return $run->fresh();
    }

    /**
     * Collect completed DataForSEO tasks concurrently and compute pins, competitors, and metrics.
     */
    public function collectResults(
        LocalGridConfig $config,
        LocalGridRun $run,
        int $maxPollAttempts = 12,
        int $pollSleepSeconds = 8
    ): LocalGridRun {
        $dfs = DataForSeoClient::forWebsite($config->website_id);
        $taskMap = $run->task_ids ?? [];
        if (empty($taskMap)) {
            throw new RuntimeException('No DataForSEO task IDs recorded for this scan run.');
        }

        $tmpPath = storage_path("app/adscljson/_tmp/run-{$run->id}.json");
        $raw = [];
        if (is_file($tmpPath)) {
            $decoded = json_decode((string) file_get_contents($tmpPath), true);
            if (is_array($decoded)) {
                $raw = $decoded;
            }
        }
        $pending = array_values(array_diff(array_keys($taskMap), array_keys($raw)));

        for ($attempt = 0; $attempt < $maxPollAttempts; $attempt++) {
            $batchIds = [];
            foreach ($pending as $pinId) {
                $taskId = (string) ($taskMap[$pinId]['task_id'] ?? '');
                if ($taskId !== '') {
                    $batchIds[$pinId] = $taskId;
                }
            }

            $batchResults = $dfs->getMapTasksBatch($batchIds);
            $stillPending = [];
            foreach ($pending as $pinId) {
                $res = $batchResults[$pinId] ?? null;
                if (!$res) {
                    $stillPending[] = $pinId;
                    continue;
                }

                $statusCode = (int) ($res['status_code'] ?? 0);
                if ($statusCode === 20000) {
                    // Trim heavy unused DataForSEO fields (reviews, timetable, images) before caching on disk
                    $firstRes = $res['result'][0] ?? [];
                    $trimmedItems = array_map(static function (array $i): array {
                        return [
                            'type' => $i['type'] ?? null,
                            'rank_group' => $i['rank_group'] ?? null,
                            'title' => $i['title'] ?? null,
                            'domain' => $i['domain'] ?? null,
                            'cid' => $i['cid'] ?? null,
                            'rating' => $i['rating'] ?? null,
                            'category' => $i['category'] ?? null,
                            'address' => $i['address'] ?? null,
                            'latitude' => $i['latitude'] ?? null,
                            'longitude' => $i['longitude'] ?? null,
                        ];
                    }, array_slice($firstRes['items'] ?? [], 0, self::CAP));

                    $raw[$pinId] = [
                        'status_code' => 20000,
                        'result' => [[
                            'check_url' => $firstRes['check_url'] ?? null,
                            'items' => $trimmedItems,
                        ]],
                    ];
                } elseif ($statusCode === 40102) {
                    // 40102 = No Search Results (e.g., pin over water/unpopulated area) -> valid empty pin
                    $raw[$pinId] = ['status_code' => 40102, 'result' => [['items' => []]]];
                } elseif (in_array($statusCode, [40601, 40602], true) || $statusCode === 0) {
                    $stillPending[] = $pinId;
                } else {
                    $msg = sprintf(
                        'DataForSEO task_get failed at %s (%d): %s',
                        $pinId,
                        $statusCode,
                        (string) ($res['status_message'] ?? 'Unknown error')
                    );
                    $run->update(['status' => 'failed', 'error_message' => $msg]);
                    throw new RuntimeException($msg);
                }
            }

            $pending = $stillPending;
            File::ensureDirectoryExists(dirname($tmpPath), 0775);
            File::put($tmpPath, json_encode($raw, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            $run->update(['collected_pins' => count($raw)]);

            if (empty($pending)) {
                break;
            }

            if ($attempt < $maxPollAttempts - 1 && $pollSleepSeconds > 0) {
                sleep($pollSleepSeconds);
            }
        }

        if (!empty($pending)) {
            $run->update([
                'status' => 'collecting',
                'collected_pins' => count($raw),
                'error_message' => sprintf('%d of %d pins still processing at DataForSEO...', count($pending), count($taskMap)),
            ]);

            return $run->fresh();
        }

        if (is_file($tmpPath)) {
            @unlink($tmpPath);
        }

        return $this->finalizeRunFromRaw($config, $run, $taskMap, $raw);
    }

    /**
     * Build normalized pins, competitors, summary metrics, and static map image from raw results.
     *
     * @param  array<string, array<string, mixed>>  $taskMap
     * @param  array<string, array<string, mixed>>  $raw
     */
    public function finalizeRunFromRaw(LocalGridConfig $config, LocalGridRun $run, array $taskMap, array $raw): LocalGridRun
    {
        $cap = self::CAP;
        $totalPins = count($taskMap);
        $lat0 = (float) $config->center_lat;
        $lng0 = (float) $config->center_lng;
        $targetCid = (string) $config->target_cid;

        $mi = static fn (?float $lat, ?float $lng): array => [
            (($lng ?? $lng0) - $lng0) * cos(deg2rad($lat0)) * 69.172,
            (($lat ?? $lat0) - $lat0) * 69.0,
        ];

        $comp = [];
        $pins = [];

        foreach ($taskMap as $pinId => $meta) {
            $p = $meta['pin'];
            $res = $raw[$pinId]['result'][0] ?? [];
            $items = array_values(array_filter(
                $res['items'] ?? [],
                static fn (array $i): bool => ($i['type'] ?? null) === 'maps_search'
            ));

            $top = [];
            $targetRank = null;
            foreach (array_slice($items, 0, $cap) as $i) {
                $cid = (string) ($i['cid'] ?? '');
                $rank = (int) ($i['rank_group'] ?? 0);
                if ($cid === $targetCid && $targetRank === null) {
                    $targetRank = $rank;
                }
                $top[] = [
                    'r' => $rank,
                    'n' => $i['title'] ?? null,
                    'd' => $i['domain'] ?? null,
                    'c' => $cid,
                    's' => $i['rating']['value'] ?? null,
                    'v' => $i['rating']['votes_count'] ?? null,
                    'cat' => $i['category'] ?? null,
                    'a' => $i['address'] ?? null,
                ];
            }

            $pins[] = [
                'id' => $p['id'],
                'row' => (int) $p['row'],
                'col' => (int) $p['col'],
                'lat' => (float) $p['lat'],
                'lng' => (float) $p['lng'],
                'x' => (float) $p['east_mi'],
                'y' => (float) $p['north_mi'],
                'rank' => $targetRank,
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
                if (!isset($comp[$cid])) {
                    $comp[$cid] = ['ranks' => []];
                }
                $comp[$cid]['ranks'][$p['id']] = (int) $i['rank_group'];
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

        if (!isset($comp[$targetCid])) {
            $comp[$targetCid] = [
                'ranks' => [],
                'name' => $config->title,
                'domain' => $config->target_domain,
                'address' => $config->address,
                'category' => $config->category,
                'rating' => $config->rating,
                'votes' => $config->votes,
                'lat' => $lat0,
                'lng' => $lng0,
            ];
        }

        $comps = [];
        foreach ($comp as $cid => $c) {
            if (empty($c['name'])) {
                continue;
            }
            [$x, $y] = $mi(
                isset($c['lat']) ? (float) $c['lat'] : null,
                isset($c['lng']) ? (float) $c['lng'] : null
            );
            $m = $this->computeMetrics($c['ranks'], $totalPins, $cap);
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

        $targetComp = collect($comps)->firstWhere('target', true);
        $top12 = array_slice($comps, 0, 12);
        $inTop12 = collect($top12)->contains('target', true);
        $finalComps = ($inTop12 || !$targetComp) ? $top12 : array_merge(array_slice($comps, 0, 11), [$targetComp]);

        $targetMetrics = $this->computeMetrics($targetComp['ranks'] ?? [], $totalPins, $cap);

        $mapPath = null;
        try {
            $mapZoom = $this->chooseMapZoom($config);
            $mapPath = GoogleStaticMapClient::forWebsite($config->website_id)
                ->ensureMapImage($lat0, $lng0, $mapZoom);
        } catch (\Throwable $e) {
            // Map image is optional visual enhancement; grid still renders cleanly without it.
        }

        $reportJsonPath = $run->writeReportJson($pins, $finalComps);

        $run->update([
            'status' => 'completed',
            'collected_pins' => $totalPins,
            'found_count' => $targetMetrics['found'],
            'top1_count' => $targetMetrics['top1'],
            'top3_count' => $targetMetrics['top3'],
            'arp' => $targetMetrics['arp'],
            'atrp' => $targetMetrics['atrp'],
            'solv_pct' => $targetMetrics['solv'],
            'pins_data' => null,
            'competitors_data' => null,
            'task_ids' => null,
            'map_image_path' => $mapPath,
            'report_json_path' => $reportJsonPath,
            'error_message' => null,
            'completed_at' => now(),
        ]);

        return $run->fresh();
    }
}
