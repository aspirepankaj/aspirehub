<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class DataForSeoService
{
    private const BASE_URL = 'https://api.dataforseo.com/v3/';

    public function __construct(
        private readonly GridSecretsService $secrets,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>|null  $payload
     * @return array<string, mixed>
     */
    public function request(string $path, ?array $payload = null): array
    {
        $login = $this->secrets->get('DFS_LOGIN');
        $password = $this->secrets->get('DFS_PASSWORD');

        $client = Http::withBasicAuth($login, $password)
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

        return (float) ($res['tasks'][0]['result'][0]['money']['balance'] ?? 0.0);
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
            'limit' => 100,
        ]])['tasks'][0] ?? [];

        return [
            'cost' => $task['cost'] ?? 0,
            'items' => $task['result'][0]['items'] ?? [],
        ];
    }

    /**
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
     * @param  array<string, mixed>  $taskPayload
     * @return array<string, mixed>
     */
    public function postMapTask(array $taskPayload): array
    {
        $res = $this->request('serp/google/maps/task_post', [$taskPayload]);

        return $res['tasks'][0] ?? [];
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

