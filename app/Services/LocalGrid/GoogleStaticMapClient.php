<?php

namespace App\Services\LocalGrid;

use App\Modules\CRM\Websites\Models\WebsiteIntegration;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class GoogleStaticMapClient
{
    public function __construct(
        private readonly string $apiKey,
    ) {}

    public static function forWebsite(int $websiteId): self
    {
        $integration = WebsiteIntegration::where('website_id', $websiteId)
            ->where('integration_type', 'local_grid')
            ->first();

        $creds = $integration?->api_credentials ?? [];
        $key = trim((string) ($creds['gmaps_key'] ?? ''));

        return new self($key);
    }

    /**
     * Fetch (or return cached) Google Static Map path relative to the `public` storage disk.
     */
    public function ensureMapImage(float $lat, float $lng, int $zoom = 13): ?string
    {
        $relativePath = sprintf('local-grids/maps/%.6f_%.6f_z%d.png', $lat, $lng, $zoom);

        if (Storage::disk('public')->exists($relativePath)) {
            return $relativePath;
        }

        if ($this->apiKey === '') {
            return null;
        }

        $query = http_build_query([
            'center' => sprintf('%s,%s', $lat, $lng),
            'zoom' => $zoom,
            'size' => '640x640',
            'scale' => 2,
            'maptype' => 'roadmap',
            'key' => $this->apiKey,
        ]);

        $styles = '&style=' . urlencode('feature:poi|element:labels|visibility:off')
            . '&style=' . urlencode('feature:transit|visibility:off');

        $url = 'https://maps.googleapis.com/maps/api/staticmap?' . $query . $styles;
        $response = Http::timeout(60)->get($url);

        $contentType = (string) $response->header('Content-Type');
        if ($response->failed() || ! str_starts_with($contentType, 'image/')) {
            throw new RuntimeException(
                'Google Static Maps did not return an image: ' . substr($response->body(), 0, 250)
            );
        }

        Storage::disk('public')->put($relativePath, $response->body());

        return $relativePath;
    }
}
