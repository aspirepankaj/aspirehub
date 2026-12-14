<?php

namespace App\Services\LocalGrid;

use App\Modules\CRM\Websites\Models\WebsiteIntegration;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DataForSeoClient
{
    private const BASE_URL = 'https://api.dataforseo.com/v3/';

    public function __construct(
        private readonly string $login,
        private readonly string $password,
    ) {
        if (trim($this->login) === '' || trim($this->password) === '') {
            throw new RuntimeException('DataForSEO login and password are required for this website.');
        }
    }

    /**
     * Build a DataForSEO client using the website's saved Local Map Grid credentials.
     */
    public static function forWebsite(int $websiteId): self
    {
        $integration = WebsiteIntegration::where('website_id', $websiteId)
            ->where('integration_type', 'local_grid')
            ->first();

        $creds = $integration?->api_credentials ?? [];
        $login = trim((string) ($creds['dfs_login'] ?? ''));
        $password = trim((string) ($creds['dfs_password'] ?? ''));

        if (!$integration || $login === '' || $password === '') {
            throw new RuntimeException('Local Map Grid (DataForSEO) credentials are not configured for this website.');
        }

        return new self($login, $password);
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $payload
     * @return array<string, mixed>
     */
    public function request(string $path, ?array $payload = null): array
    {
        $client = Http::withBasicAuth($this->login, $this->password)
            ->timeout(120)
            ->acceptJson();

        $url = self::BASE_URL . ltrim($path, '/');

        $response = $payload === null
            ? $client->get($url)
            : $client->asJson()->post($url, $payload);

        if ($response->failed()) {
            throw new RuntimeException(
                sprintf('DataForSEO HTTP %d on %s: %s', $response->status(), $path, substr($response->body(), 0, 300))
            );
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new RuntimeException("Invalid JSON response from DataForSEO on {$path}.");
        }

        return $json;
    }

    public function balance(): float
    {
        $res = $this->request('appendix/user_data');
        $statusCode = (int) ($res['status_code'] ?? 0);
        if ($statusCode !== 20000) {
            throw new RuntimeException((string) ($res['status_message'] ?? 'DataForSEO authentication failed.'));
        }

        return (float) ($res['tasks'][0]['result'][0]['money']['balance'] ?? 0.0);
    }

    /**
     * Search Google Maps live results to look up business CID and coordinates.
     *
     * @return array{cost: mixed, items: array<int, array<string, mixed>>}
     */
    public function findMaps(string $query, string $at, int $zoom = 12): array
    {
        [$lat, $lng] = array_map('trim', explode(',', $at, 2));

        $task = $this->request('serp/google/maps/live/advanced', [[
            'keyword' => $query,
            'language_code' => 'en',
            'location_coordinate' => "{$lat},{$lng},{$zoom}z",
            'depth' => 20,
        ]])['tasks'][0] ?? [];

        return [
            'cost' => $task['cost'] ?? 0,
            'items' => $task['result'][0]['items'] ?? [],
        ];
    }

    /**
     * @return array{cost: mixed, items: array<int, array<string, mixed>>}
     */
    public function findListings(string $name, string $near, int $radiusKm = 60): array
    {
        [$lat, $lng] = array_map('trim', explode(',', $near, 2));

        $task = $this->request('business_data/business_listings/search/live', [[
            'title' => $name,
            'location_coordinate' => "{$lat},{$lng},{$radiusKm}",
            'limit' => 50,
        ]])['tasks'][0] ?? [];

        return [
            'cost' => $task['cost'] ?? 0,
            'items' => $task['result'][0]['items'] ?? [],
        ];
    }

    /**
     * @param  array<string, mixed>  $taskPayload
     * @return array<string, mixed>
     */
    public function postMapTask(array $taskPayload): array
    {
        $res = $this->request('serp/google/maps/task_post', [$taskPayload]);

        return $res['tasks'][0] ?? [];
    }

    /**
     * Post multiple Google Maps tasks in a single DataForSEO batch request.
     *
     * @param  array<int, array<string, mixed>>  $taskPayloads
     * @return array<int, array<string, mixed>>
     */
    public function postMapTasksBatch(array $taskPayloads): array
    {
        $res = $this->request('serp/google/maps/task_post', array_values($taskPayloads));

        return $res['tasks'] ?? [];
    }

    /**
     * Fetch multiple Google Maps task results concurrently using Http::pool.
     *
     * @param  array<string, string>  $pinTaskIds  [pinId => taskId]
     * @return array<string, array<string, mixed>>
     */
    public function getMapTasksBatch(array $pinTaskIds): array
    {
        if (empty($pinTaskIds)) {
            return [];
        }

        $login = $this->login;
        $password = $this->password;

        $responses = Http::pool(function (Pool $pool) use ($pinTaskIds, $login, $password) {
            foreach ($pinTaskIds as $pinId => $taskId) {
                $pool->as((string) $pinId)
                    ->withBasicAuth($login, $password)
                    ->timeout(25)
                    ->acceptJson()
                    ->get(self::BASE_URL . "serp/google/maps/task_get/advanced/{$taskId}");
            }
        });

        $results = [];
        foreach ($responses as $pinId => $response) {
            if ($response instanceof \Throwable || !$response->successful()) {
                continue;
            }
            $json = $response->json();
            if (is_array($json) && !empty($json['tasks'][0])) {
                $results[(string) $pinId] = $json['tasks'][0];
            }
        }

        return $results;
    }

    /**
     * @return array<string, mixed>
     */
    public function getMapTask(string $taskId): array
    {
        $res = $this->request("serp/google/maps/task_get/advanced/{$taskId}");

        return $res['tasks'][0] ?? [];
    }
}
