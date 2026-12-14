<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleStaticMapService
{
    public function __construct(
        private readonly GridSecretsService $secrets,
    ) {}

    /**
     * Fetch (or load cached) Google Static Map as a PNG data URI.
     *
     * @param  array{0: float, 1: float}  $center
     */
    public function getMapDataUri(string $runDir, array $center, bool $fetchIfMissing = true): ?string
    {
        $pngPath = rtrim($runDir, DIRECTORY_SEPARATOR . '/') . DIRECTORY_SEPARATOR . 'basemap.png';
        $sharedPath = dirname($runDir) . DIRECTORY_SEPARATOR . '_maps' . DIRECTORY_SEPARATOR
            . sprintf('%.6f_%.6f.png', $center[0], $center[1]);

        if (! is_file($pngPath) && is_file($sharedPath)) {
            @copy($sharedPath, $pngPath);
        }

        if (! is_file($pngPath)) {
            if (! $fetchIfMissing || ! $this->secrets->has('GMAPS_KEY')) {
                return null;
            }

            $query = http_build_query([
                'center' => sprintf('%s,%s', $center[0], $center[1]),
                'zoom' => config('grids.map.zoom', 13),
                'size' => sprintf('%dx%d', config('grids.map.width', 640), config('grids.map.height', 640)),
                'scale' => config('grids.map.scale', 2),
                'maptype' => 'roadmap',
                'key' => $this->secrets->get('GMAPS_KEY'),
            ]);

            // Google Static Maps accepts repeated `style` parameters
            $styles = '&style=' . urlencode('feature:poi|element:labels|visibility:off')
                . '&style=' . urlencode('feature:transit|visibility:off');

            $url = 'https://maps.googleapis.com/maps/api/staticmap?' . $query . $styles;
            $response = Http::timeout(60)->get($url);

            $contentType = (string) $response->header('Content-Type');
            if ($response->failed() || ! str_starts_with($contentType, 'image/')) {
                throw new RuntimeException(
                    'Google Static Maps did not return an image: ' . substr($response->body(), 0, 300)
                );
            }

            $body = $response->body();
            file_put_contents($pngPath, $body);

            $sharedDir = dirname($sharedPath);
            if (! is_dir($sharedDir)) {
                mkdir($sharedDir, 0775, true);
            }
            file_put_contents($sharedPath, $body);
        }

        $bytes = file_get_contents($pngPath);
        if ($bytes === false) {
            return null;
        }

        return 'data:image/png;base64,' . base64_encode($bytes);
    }
}

