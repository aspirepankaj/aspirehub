<?php

namespace App\Modules\CRM\LocalGrid\Models;

use App\Modules\CRM\Websites\Models\Website;
use App\Modules\CRM\Websites\Models\WebsiteIntegration;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\File;

class LocalGridRun extends Model
{
    protected $table = 'adspv_local_grid_runs';

    protected $fillable = [
        'grid_config_id',
        'website_id',
        'run_month',
        'scan_date',
        'status',
        'total_pins',
        'posted_pins',
        'collected_pins',
        'found_count',
        'top1_count',
        'top3_count',
        'arp',
        'atrp',
        'solv_pct',
        'pins_data',
        'competitors_data',
        'task_ids',
        'map_image_path',
        'report_json_path',
        'error_message',
        'triggered_by',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'scan_date' => 'date',
        'total_pins' => 'integer',
        'posted_pins' => 'integer',
        'collected_pins' => 'integer',
        'found_count' => 'integer',
        'top1_count' => 'integer',
        'top3_count' => 'integer',
        'arp' => 'float',
        'atrp' => 'float',
        'solv_pct' => 'float',
        'pins_data' => 'array',
        'competitors_data' => 'array',
        'task_ids' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function config(): BelongsTo
    {
        return $this->belongsTo(LocalGridConfig::class, 'grid_config_id');
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class, 'website_id');
    }

    /**
     * Resolve relative storage/app path under adscljson/{client}/{website}/local_grid/{year}/{month}/.
     */
    public function resolveReportRelativePath(): string
    {
        $website = $this->relationLoaded('website')
            ? $this->website
            : Website::with('client.user')->find($this->website_id);

        $client = $website?->client;
        $folders = WebsiteIntegration::resolveFolders($client, $website);
        $clientFolder = $folders['clientFolder'] ?: 'client';
        $websiteFolder = $folders['websiteFolder'] ?: ('site-' . $this->website_id);

        $date = $this->scan_date ?? now();
        $year = $date->format('Y');
        $month = strtolower($date->format('F'));

        return "adscljson/{$clientFolder}/{$websiteFolder}/local_grid/{$year}/{$month}/grid-{$this->grid_config_id}-run-{$this->id}.json";
    }

    /**
     * Persist heavy pins and competitors arrays to JSON on disk and return relative path.
     *
     * @param  array<int, array<string, mixed>>  $pins
     * @param  array<int, array<string, mixed>>  $competitors
     */
    public function writeReportJson(array $pins, array $competitors): string
    {
        $relativePath = $this->report_json_path ?: $this->resolveReportRelativePath();
        $fullPath = storage_path('app/' . $relativePath);

        File::ensureDirectoryExists(dirname($fullPath), 0775);
        File::put($fullPath, json_encode([
            'run_id' => $this->id,
            'grid_config_id' => $this->grid_config_id,
            'website_id' => $this->website_id,
            'run_month' => $this->run_month,
            'scan_date' => $this->scan_date?->format('Y-m-d'),
            'pins' => $pins,
            'competitors' => $competitors,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return $relativePath;
    }

    /**
     * Load pins and competitors from JSON file on disk (with DB fallback for legacy rows).
     *
     * @return array{pins: array<int, array<string, mixed>>, competitors: array<int, array<string, mixed>>}
     */
    public function readReportJson(): array
    {
        if (!empty($this->report_json_path)) {
            $fullPath = storage_path('app/' . $this->report_json_path);
            if (is_file($fullPath)) {
                $decoded = json_decode((string) file_get_contents($fullPath), true);
                if (is_array($decoded)) {
                    return [
                        'pins' => $decoded['pins'] ?? [],
                        'competitors' => $decoded['competitors'] ?? [],
                    ];
                }
            }
        }

        return [
            'pins' => $this->pins_data ?? [],
            'competitors' => $this->competitors_data ?? [],
        ];
    }

    public function deleteReportJson(): void
    {
        if (empty($this->report_json_path)) {
            return;
        }

        $fullPath = storage_path('app/' . $this->report_json_path);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
