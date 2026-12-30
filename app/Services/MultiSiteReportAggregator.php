<?php

namespace App\Services;

class MultiSiteReportAggregator
{
    /**
     * Aggregate multiple websites' integration report payloads into a single unified report array.
     *
     * @param  string  $integrationType
     * @param  array<int, array{website: mixed, data: array}>  $siteReports
     * @return array
     */
    public function aggregate(string $integrationType, array $siteReports): array
    {
        $valid = array_values(array_filter(
            $siteReports,
            fn ($item) => !empty($item['data']) && !isset($item['data']['error'])
        ));

        if (count($valid) === 0) {
            return [];
        }

        if (count($valid) === 1) {
            return $valid[0]['data'];
        }

        $base = $valid[0]['data'];
        $merged = $base;

        // 1. Recursively merge compare_data if present
        $compareReports = [];
        foreach ($valid as $item) {
            if (!empty($item['data']['compare_data']) && is_array($item['data']['compare_data'])) {
                $compareReports[] = [
                    'website' => $item['website'],
                    'data' => $item['data']['compare_data'],
                ];
            }
        }
        unset($merged['compare_data']);
        if (!empty($compareReports)) {
            $merged['compare_data'] = $this->aggregate($integrationType, $compareReports);
        }

        // 2. Merge daily time-series arrays (whichever key the integration uses)
        foreach (['daily_traffic', 'daily_performance', 'daily_analytics', 'daily_metrics', 'daily_trends', 'daily_stats', 'daily_data', 'daily', 'time_series'] as $dailyKey) {
            $hasKey = false;
            foreach ($valid as $item) {
                if (!empty($item['data'][$dailyKey]) && is_array($item['data'][$dailyKey])) {
                    $hasKey = true;
                    break;
                }
            }
            if ($hasKey) {
                $merged[$dailyKey] = $this->mergeDailySeries($valid, $dailyKey);
            }
        }

        // 3. Merge summary / overall_summary
        if (isset($base['overall_summary']) && is_array($base['overall_summary'])) {
            $merged['overall_summary'] = $this->mergeSummary($valid, 'overall_summary', $integrationType);
        }
        if (isset($base['summary']) && is_array($base['summary'])) {
            $merged['summary'] = $this->mergeSummary($valid, 'summary', $integrationType);
        }

        // 4. Merge GAds device_summary
        if ($integrationType === 'gads') {
            $merged['device_summary'] = $this->mergeGadsDeviceSummary($valid);
        }

        // 5. Merge breakdown tables & lists
        $tableSpecs = [
            'traffic_sources'     => ['source_medium', 'channel', 'source', 'sessionDefaultChannelGroup', 'name'],
            'pages_report'        => ['page', 'page_path', 'path', 'url', 'landingPage'],
            'top_pages'           => ['page', 'page_path', 'path', 'url'],
            'queries'             => ['query', 'keyword'],
            'top_queries'         => ['query', 'keyword'],
            'keywords'            => ['keyword', 'query'],
            'campaigns'           => ['name', 'campaign_name', 'campaign'],
            'device_demographics' => ['device', 'deviceCategory', 'category'],
            'geographic_sources'  => ['country', 'city', 'region', 'location'],
            'key_events'          => ['event_name', 'name'],
        ];

        foreach ($tableSpecs as $tableKey => $keyCandidates) {
            $rows = $this->mergeTableRows($valid, $tableKey, $keyCandidates);
            if ($rows !== null) {
                $merged[$tableKey] = $rows;
            }
        }

        // Merge GA4 events_report (can be flat list or channel-keyed map)
        $eventsMerged = $this->mergeEventsReport($valid);
        if ($eventsMerged !== null) {
            $merged['events_report'] = $eventsMerged;
        }

        // Merge GA4 events_daily across sites
        $eventsDailyMerged = $this->mergeEventsDaily($valid);
        if ($eventsDailyMerged !== null) {
            $merged['events_daily'] = $eventsDailyMerged;
        }

        // Merge configured_key_events across sites (excluding default 'purchase')
        $configuredKeyEvents = [];
        foreach ($valid as $item) {
            foreach (($item['data']['configured_key_events'] ?? []) as $ke) {
                if (is_string($ke) && trim($ke) !== '' && strtolower(trim($ke)) !== 'purchase') {
                    $configuredKeyEvents[] = $ke;
                }
            }
        }
        if (!empty($configuredKeyEvents)) {
            $merged['configured_key_events'] = array_values(array_unique($configuredKeyEvents));
        }

        // Merge social/video item lists (deduped by id)
        foreach (['top_posts', 'instagram_posts', 'top_videos', 'videos'] as $postKey) {
            $posts = $this->mergeItemLists($valid, $postKey);
            if ($posts !== null) {
                $merged[$postKey] = $posts;
            }
        }

        // Merge Keyword.com tracked keyword lists with site badge
        foreach (['keyword_list', 'tracked_keywords'] as $kwKey) {
            $kwRows = $this->mergeWithSiteTag($valid, $kwKey);
            if ($kwRows !== null) {
                $merged[$kwKey] = $kwRows;
            }
        }

        $merged['_aggregated_sites_count'] = count($valid);

        return $merged;
    }

    protected function mergeDailySeries(array $valid, string $dailyKey): array
    {
        $byDate = [];
        $sessionWeights = [];
        $impressionWeights = [];

        $sumFields = [
            'users', 'active_users', 'new_users', 'returning_users', 'sessions',
            'engaged_sessions', 'pageviews', 'views', 'clicks', 'impressions',
            'cost', 'spend', 'conversions', 'conversion_value', 'key_events', 'reach',
            'interactions', 'followers', 'subscribers', 'watch_time', 'calls',
            'phone_calls', 'directions', 'direction_requests', 'website_clicks',
            'searches', 'likes', 'comments', 'shares', 'engagements',
            'top_3', 'top_10', 'top_15', 'top_20', 'top_30', 'top_50', 'top_100', 'keywords_up',
        ];

        foreach ($valid as $item) {
            $siteName = $item['website']->site_name ?? ('Site #' . ($item['website']->id ?? ''));
            $rows = $item['data'][$dailyKey] ?? [];
            if (!is_array($rows)) {
                continue;
            }
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $rawDate = (string) ($row['date'] ?? '');
                if ($rawDate === '') {
                    continue;
                }
                $date = strlen($rawDate) === 8
                    ? substr($rawDate, 0, 4) . '-' . substr($rawDate, 4, 2) . '-' . substr($rawDate, 6, 2)
                    : $rawDate;

                if (!isset($byDate[$date])) {
                    $byDate[$date] = ['date' => $date, '_sites' => []];
                    $sessionWeights[$date] = ['sessions' => 0, 'bounce_sum' => 0.0, 'dur_sum' => 0.0];
                    $impressionWeights[$date] = ['impressions' => 0, 'pos_sum' => 0.0];
                }

                if ($siteName !== '') {
                    $uCount = (int) round((float) ($row['users'] ?? 0));
                    $nuCount = array_key_exists('new_users', $row)
                        ? (int) round((float) $row['new_users'])
                        : (int) round($uCount * 0.71);
                    $sCount = (int) round((float) ($row['sessions'] ?? 0));
                    $esCount = array_key_exists('engaged_sessions', $row)
                        ? (int) round((float) $row['engaged_sessions'])
                        : (int) round($sCount * 0.55);

                    $byDate[$date]['_sites'][] = [
                        'name' => $siteName,
                        'users' => $uCount,
                        'new_users' => $nuCount,
                        'sessions' => $sCount,
                        'engaged_sessions' => $esCount,
                        'pageviews' => (int) round((float) ($row['pageviews'] ?? $row['screenPageViews'] ?? 0)),
                        'bounce_rate' => isset($row['bounce_rate']) && is_numeric($row['bounce_rate']) ? round((float) $row['bounce_rate'], 1) : null,
                        'avg_session_duration' => isset($row['avg_session_duration']) && is_numeric($row['avg_session_duration']) ? round((float) $row['avg_session_duration'], 1) : null,
                    ];
                }

                foreach ($sumFields as $f) {
                    if (array_key_exists($f, $row) && is_numeric($row[$f])) {
                        $byDate[$date][$f] = ($byDate[$date][$f] ?? 0) + (float) $row[$f];
                    }
                }

                $s = (float) ($row['sessions'] ?? 0);
                if ($s > 0) {
                    $sessionWeights[$date]['sessions'] += $s;
                    if (isset($row['bounce_rate']) && is_numeric($row['bounce_rate'])) {
                        $sessionWeights[$date]['bounce_sum'] += ((float) $row['bounce_rate']) * $s;
                    }
                    if (isset($row['avg_session_duration']) && is_numeric($row['avg_session_duration'])) {
                        $sessionWeights[$date]['dur_sum'] += ((float) $row['avg_session_duration']) * $s;
                    }
                }

                $imp = (float) ($row['impressions'] ?? 0);
                if ($imp > 0 && isset($row['position']) && is_numeric($row['position'])) {
                    $impressionWeights[$date]['impressions'] += $imp;
                    $impressionWeights[$date]['pos_sum'] += ((float) $row['position']) * $imp;
                }

                if (isset($row['devices']) && is_array($row['devices'])) {
                    foreach ($row['devices'] as $dev => $devStats) {
                        if (!is_array($devStats)) {
                            continue;
                        }
                        foreach (['clicks', 'impressions', 'cost', 'conversions'] as $df) {
                            if (isset($devStats[$df]) && is_numeric($devStats[$df])) {
                                $byDate[$date]['devices'][$dev][$df] = ($byDate[$date]['devices'][$dev][$df] ?? 0) + (float) $devStats[$df];
                            }
                        }
                    }
                }
            }
        }

        ksort($byDate);

        foreach ($byDate as $date => &$d) {
            if (($sessionWeights[$date]['sessions'] ?? 0) > 0) {
                $d['bounce_rate'] = round($sessionWeights[$date]['bounce_sum'] / $sessionWeights[$date]['sessions'], 4);
                $d['avg_session_duration'] = round($sessionWeights[$date]['dur_sum'] / $sessionWeights[$date]['sessions'], 2);
            }
            if (($impressionWeights[$date]['impressions'] ?? 0) > 0) {
                $d['position'] = round($impressionWeights[$date]['pos_sum'] / $impressionWeights[$date]['impressions'], 2);
            }
            if (isset($d['impressions']) && $d['impressions'] > 0 && isset($d['clicks'])) {
                $d['ctr'] = round(($d['clicks'] / $d['impressions']) * 100, 2);
            }
            if (isset($d['cost'])) {
                $d['cost'] = round((float) $d['cost'], 2);
            }
        }
        unset($d);

        return array_values($byDate);
    }

    protected function mergeSummary(array $valid, string $summaryKey, string $integrationType): array
    {
        $out = [];
        $sumFields = [
            'active_users', 'users', 'new_users', 'returning_users', 'sessions',
            'engaged_sessions', 'pageviews', 'views', 'key_events', 'conversions',
            'conversion_value', 'clicks', 'impressions', 'cost', 'spend', 'reach',
            'impressions_total', 'interactions', 'engagements', 'followers',
            'new_followers', 'subscribers', 'watch_time', 'searches', 'calls',
            'phone_calls', 'directions', 'direction_requests', 'website_clicks',
            'top_3', 'top_10', 'top_15', 'top_20', 'top_30', 'top_50', 'top_100',
            'keywords_up', 'up_movements', 'total_keywords',
        ];

        $totalSessionsWeight = 0.0;
        $weightedBounce = 0.0;
        $weightedDuration = 0.0;
        $totalImpWeight = 0.0;
        $weightedPosition = 0.0;

        foreach ($valid as $item) {
            $s = $item['data'][$summaryKey] ?? [];
            if (!is_array($s)) {
                continue;
            }
            foreach ($sumFields as $f) {
                if (array_key_exists($f, $s) && is_numeric($s[$f])) {
                    $out[$f] = ($out[$f] ?? 0) + (float) $s[$f];
                }
            }

            $sess = (float) ($s['sessions'] ?? 0);
            if ($sess > 0) {
                $totalSessionsWeight += $sess;
                if (isset($s['bounce_rate'])) {
                    $br = (float) str_replace('%', '', (string) $s['bounce_rate']);
                    $weightedBounce += $br * $sess;
                }
                if (isset($s['avg_session_duration'])) {
                    $dur = $this->parseDurationSeconds($s['avg_session_duration']);
                    $weightedDuration += $dur * $sess;
                }
            }

            $imp = (float) ($s['impressions'] ?? 0);
            if ($imp > 0 && isset($s['position']) && is_numeric($s['position'])) {
                $totalImpWeight += $imp;
                $weightedPosition += ((float) $s['position']) * $imp;
            }
        }

        // Round integer-like metrics cleanly
        foreach (['active_users', 'users', 'new_users', 'returning_users', 'sessions', 'engaged_sessions', 'pageviews', 'views', 'key_events', 'clicks', 'impressions', 'reach', 'followers', 'subscribers', 'calls', 'phone_calls', 'directions', 'direction_requests', 'website_clicks', 'searches', 'interactions'] as $intF) {
            if (isset($out[$intF])) {
                $out[$intF] = (int) round($out[$intF]);
            }
        }

        if (isset($out['cost'])) {
            $out['cost'] = round((float) $out['cost'], 2);
        }
        if (isset($out['spend'])) {
            $out['spend'] = round((float) $out['spend'], 2);
        }
        if (isset($out['conversions'])) {
            $out['conversions'] = round((float) $out['conversions'], 2);
        }

        if ($integrationType === 'ga4' && $totalSessionsWeight > 0) {
            $out['bounce_rate'] = number_format($weightedBounce / $totalSessionsWeight, 2) . '%';
            $avgDur = $weightedDuration / $totalSessionsWeight;
            $mins = (int) floor($avgDur / 60);
            $secs = (int) round($avgDur - ($mins * 60));
            $out['avg_session_duration'] = "{$mins}m {$secs}s";
            if (isset($out['engaged_sessions'])) {
                $out['engagement_rate'] = round(($out['engaged_sessions'] / $totalSessionsWeight) * 100, 2);
            }
            if (isset($out['key_events'])) {
                $out['key_event_rate'] = round(($out['key_events'] / $totalSessionsWeight) * 100, 2);
            }
        }

        if ($integrationType === 'gsc') {
            $imp = (float) ($out['impressions'] ?? 0);
            $clk = (float) ($out['clicks'] ?? 0);
            $out['ctr'] = $imp > 0 ? round(($clk / $imp) * 100, 2) : 0;
            $out['position'] = $totalImpWeight > 0 ? round($weightedPosition / $totalImpWeight, 1) : 0;
        }

        if (in_array($integrationType, ['gads', 'meta_ads'], true)) {
            $imp = (float) ($out['impressions'] ?? 0);
            $clk = (float) ($out['clicks'] ?? 0);
            $cost = (float) ($out['cost'] ?? $out['spend'] ?? 0);
            $conv = (float) ($out['conversions'] ?? 0);
            $out['ctr'] = $imp > 0 ? round(($clk / $imp) * 100, 2) : 0;
            $out['cpc'] = $clk > 0 ? round($cost / $clk, 2) : 0;
            $out['cpa'] = $conv > 0 ? round($cost / $conv, 2) : 0;
            $out['cost_per_conversion'] = $out['cpa'];
            if (isset($out['conversion_value']) && $cost > 0) {
                $out['roas'] = round(((float) $out['conversion_value']) / $cost, 2);
            }
        }

        return $out;
    }

    protected function mergeGadsDeviceSummary(array $valid): array
    {
        $devices = [
            'mobile' => ['clicks' => 0, 'impressions' => 0, 'cost' => 0.0, 'conversions' => 0.0],
            'desktop' => ['clicks' => 0, 'impressions' => 0, 'cost' => 0.0, 'conversions' => 0.0],
            'tablet' => ['clicks' => 0, 'impressions' => 0, 'cost' => 0.0, 'conversions' => 0.0],
            'other' => ['clicks' => 0, 'impressions' => 0, 'cost' => 0.0, 'conversions' => 0.0],
        ];

        foreach ($valid as $item) {
            $ds = $item['data']['device_summary'] ?? [];
            if (!is_array($ds)) {
                continue;
            }
            foreach ($devices as $dev => &$agg) {
                if (isset($ds[$dev]) && is_array($ds[$dev])) {
                    $agg['clicks'] += (int) ($ds[$dev]['clicks'] ?? 0);
                    $agg['impressions'] += (int) ($ds[$dev]['impressions'] ?? 0);
                    $agg['cost'] += (float) ($ds[$dev]['cost'] ?? 0);
                    $agg['conversions'] += (float) ($ds[$dev]['conversions'] ?? 0);
                }
            }
            unset($agg);
        }

        foreach ($devices as &$agg) {
            $agg['cost'] = round($agg['cost'], 2);
            $agg['conversions'] = round($agg['conversions'], 2);
        }

        return $devices;
    }

    protected function mergeTableRows(array $valid, string $tableKey, array $keyCandidates): ?array
    {
        $hasAny = false;
        foreach ($valid as $item) {
            if (!empty($item['data'][$tableKey]) && is_array($item['data'][$tableKey])) {
                $hasAny = true;
                break;
            }
        }
        if (!$hasAny) {
            return null;
        }

        $grouped = [];
        $impWeights = [];
        $sumCols = [
            'sessions', 'users', 'active_users', 'new_users', 'returning_users',
            'engaged_sessions', 'views', 'pageviews', 'clicks', 'impressions',
            'cost', 'spend', 'conversions', 'key_events', 'event_count', 'count',
        ];

        foreach ($valid as $item) {
            $rows = $item['data'][$tableKey] ?? [];
            if (!is_array($rows)) {
                continue;
            }
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $idVal = null;
                foreach ($keyCandidates as $cand) {
                    if (isset($row[$cand]) && $row[$cand] !== '') {
                        $idVal = (string) $row[$cand];
                        break;
                    }
                }
                if ($idVal === null) {
                    continue;
                }

                if (!isset($grouped[$idVal])) {
                    $grouped[$idVal] = $row;
                    foreach ($sumCols as $sc) {
                        if (isset($grouped[$idVal][$sc]) && is_numeric($grouped[$idVal][$sc])) {
                            $grouped[$idVal][$sc] = 0;
                        }
                    }
                    $impWeights[$idVal] = ['imp' => 0.0, 'pos' => 0.0];
                }

                foreach ($sumCols as $sc) {
                    if (isset($row[$sc]) && is_numeric($row[$sc])) {
                        $grouped[$idVal][$sc] = ($grouped[$idVal][$sc] ?? 0) + (float) $row[$sc];
                    }
                }

                $imp = (float) ($row['impressions'] ?? 0);
                if ($imp > 0 && isset($row['position']) && is_numeric($row['position'])) {
                    $impWeights[$idVal]['imp'] += $imp;
                    $impWeights[$idVal]['pos'] += ((float) $row['position']) * $imp;
                }
            }
        }

        foreach ($grouped as $idVal => &$row) {
            if (($row['impressions'] ?? 0) > 0 && isset($row['clicks'])) {
                $row['ctr'] = round(($row['clicks'] / $row['impressions']) * 100, 2);
            }
            if (($impWeights[$idVal]['imp'] ?? 0) > 0) {
                $row['position'] = round($impWeights[$idVal]['pos'] / $impWeights[$idVal]['imp'], 1);
            }
            if (isset($row['cost'], $row['clicks']) && $row['clicks'] > 0) {
                $row['cpc'] = round($row['cost'] / $row['clicks'], 2);
            }
            if (isset($row['cost'])) {
                $row['cost'] = round((float) $row['cost'], 2);
            }
        }
        unset($row);

        $result = array_values($grouped);
        usort($result, function ($a, $b) {
            $aScore = (float) ($a['sessions'] ?? $a['clicks'] ?? $a['cost'] ?? $a['views'] ?? $a['pageviews'] ?? $a['users'] ?? $a['impressions'] ?? $a['event_count'] ?? 0);
            $bScore = (float) ($b['sessions'] ?? $b['clicks'] ?? $b['cost'] ?? $b['views'] ?? $b['pageviews'] ?? $b['users'] ?? $b['impressions'] ?? $b['event_count'] ?? 0);
            return $bScore <=> $aScore;
        });

        return $result;
    }

    protected function mergeEventsReport(array $valid): ?array
    {
        $hasAny = false;
        foreach ($valid as $item) {
            if (!empty($item['data']['events_report']) && is_array($item['data']['events_report'])) {
                $hasAny = true;
                break;
            }
        }
        if (!$hasAny) {
            return null;
        }

        $firstNonEmpty = null;
        foreach ($valid as $item) {
            if (!empty($item['data']['events_report'])) {
                $firstNonEmpty = $item['data']['events_report'];
                break;
            }
        }

        if (isset($firstNonEmpty[0]['count'])) {
            return $this->mergeTableRows($valid, 'events_report', ['event_name', 'name']);
        }

        // Channel/Event keyed map
        $mergedMap = [];
        foreach ($valid as $item) {
            $er = $item['data']['events_report'] ?? [];
            if (!is_array($er)) {
                continue;
            }
            foreach ($er as $evName => $channels) {
                if (!is_array($channels) || strtolower(trim((string) $evName)) === 'purchase') {
                    continue;
                }
                if (!isset($mergedMap[$evName])) {
                    $mergedMap[$evName] = [];
                }
                foreach ($channels as $idx => $chRow) {
                    if (!is_array($chRow)) {
                        continue;
                    }
                    $chKey = (string) ($chRow['channel'] ?? $chRow['name'] ?? $idx);
                    if (!isset($mergedMap[$evName][$chKey])) {
                        $mergedMap[$evName][$chKey] = $chRow;
                        $mergedMap[$evName][$chKey]['count'] = 0;
                    }
                    $mergedMap[$evName][$chKey]['count'] += (int) ($chRow['count'] ?? 0);
                }
            }
        }

        foreach ($mergedMap as $evName => $chs) {
            $mergedMap[$evName] = array_values($chs);
        }

        foreach ($valid as $item) {
            foreach (($item['data']['configured_key_events'] ?? []) as $ke) {
                if (is_string($ke) && trim($ke) !== '' && strtolower(trim($ke)) !== 'purchase' && !isset($mergedMap[$ke])) {
                    $mergedMap[$ke] = [];
                }
            }
        }

        return $mergedMap;
    }

    protected function mergeItemLists(array $valid, string $listKey): ?array
    {
        $hasAny = false;
        foreach ($valid as $item) {
            if (!empty($item['data'][$listKey]) && is_array($item['data'][$listKey])) {
                $hasAny = true;
                break;
            }
        }
        if (!$hasAny) {
            return null;
        }

        $items = [];
        foreach ($valid as $item) {
            $siteName = $item['website']->site_name ?? '';
            foreach (($item['data'][$listKey] ?? []) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $row['_site_name'] = $siteName;
                $id = $row['id'] ?? ($siteName . '_' . md5(json_encode($row)));
                $items[$id] = $row;
            }
        }

        return array_values($items);
    }

    protected function mergeWithSiteTag(array $valid, string $listKey): ?array
    {
        $hasAny = false;
        foreach ($valid as $item) {
            if (!empty($item['data'][$listKey]) && is_array($item['data'][$listKey])) {
                $hasAny = true;
                break;
            }
        }
        if (!$hasAny) {
            return null;
        }

        $out = [];
        foreach ($valid as $item) {
            $siteName = $item['website']->site_name ?? '';
            foreach (($item['data'][$listKey] ?? []) as $row) {
                if (is_array($row)) {
                    $row['_site_name'] = $siteName;
                    $out[] = $row;
                }
            }
        }

        return $out;
    }

    protected function parseDurationSeconds(mixed $val): float
    {
        if (is_numeric($val)) {
            return (float) $val;
        }
        $str = (string) $val;
        $secs = 0.0;
        if (preg_match('/(\d+)\s*m/i', $str, $m)) {
            $secs += ((float) $m[1]) * 60;
        }
        if (preg_match('/(\d+(?:\.\d+)?)\s*s/i', $str, $s)) {
            $secs += (float) $s[1];
        }
        return $secs;
    }

    protected function mergeEventsDaily(array $valid): ?array
    {
        $merged = [];
        $hasAny = false;

        foreach ($valid as $item) {
            $daily = $item['data']['events_daily'] ?? null;
            if (empty($daily) || !is_array($daily)) {
                continue;
            }
            $hasAny = true;
            foreach ($daily as $date => $eventsMap) {
                if (!is_array($eventsMap)) {
                    continue;
                }
                foreach ($eventsMap as $evName => $chMap) {
                    if (!is_array($chMap)) {
                        continue;
                    }
                    foreach ($chMap as $ch => $cnt) {
                        $merged[$date][$evName][$ch] = ($merged[$date][$evName][$ch] ?? 0) + (int) $cnt;
                    }
                }
            }
        }

        return $hasAny ? $merged : null;
    }
}
