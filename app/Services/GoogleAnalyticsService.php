<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleAnalyticsService
{
    /**
     * Fetch all accessible GA4 properties across paginated accountSummaries pages.
     *
     * Google Analytics Admin API defaults to 50 accountSummaries per page when pageSize
     * is omitted (max 200 per page). This loops through nextPageToken until exhausted.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public function fetchAccountProperties(string $accessToken): array
    {
        $propertiesList = [];
        $seenIds        = [];
        $pageToken      = null;
        $maxPages       = 50; // Safety guard against malformed pagination loops (up to 10,000 accounts)

        try {
            for ($page = 0; $page < $maxPages; $page++) {
                $http = Http::withToken($accessToken)->timeout(15);
                if (app()->environment('local')) {
                    $http = $http->withoutVerifying();
                }

                $query = ['pageSize' => 200];
                if (!empty($pageToken)) {
                    $query['pageToken'] = $pageToken;
                }

                $response = $http->get('https://analyticsadmin.googleapis.com/v1beta/accountSummaries', $query);

                if (!$response->successful()) {
                    Log::warning('GA4 accountSummaries API returned non-2xx status', [
                        'status' => $response->status(),
                        'page'   => $page + 1,
                    ]);
                    break;
                }

                $data = $response->json() ?? [];
                foreach (($data['accountSummaries'] ?? []) as $account) {
                    foreach (($account['propertySummaries'] ?? []) as $property) {
                        if (empty($property['property'])) {
                            continue;
                        }

                        $propId = str_replace('properties/', '', (string) $property['property']);
                        if (isset($seenIds[$propId])) {
                            continue;
                        }

                        $seenIds[$propId] = true;
                        $propertiesList[] = [
                            'id'   => $propId,
                            'name' => $property['displayName'] ?? 'Property',
                        ];
                    }
                }

                $pageToken = $data['nextPageToken'] ?? null;
                if (empty($pageToken)) {
                    break;
                }
            }
        } catch (\Throwable $e) {
            Log::error('GA4 Properties API Exception: ' . $e->getMessage());
        }

        return $propertiesList;
    }
}
