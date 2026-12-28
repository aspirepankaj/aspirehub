<?php

namespace App\Console\Commands;

use App\Modules\CRM\Websites\Models\Website;
use App\Modules\CRM\Websites\Models\WebsiteIntegration;
use App\Services\IntegrationSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class SyncAllIntegrationsNow extends Command
{
    protected $signature = 'integrations:sync-now
        {--client= : Optional single client ID to sync}
        {--website= : Optional single website ID to sync}
        {--type= : Optional integration type (e.g. ga4, gsc, gads, gbp, youtube)}';

    protected $description = 'Immediately refresh all connected integrations synchronously (no queue worker needed) and clear report cache';

    public function handle(IntegrationSyncService $syncService): int
    {
        @set_time_limit(0);

        $clientId = $this->option('client') ? (int) $this->option('client') : null;
        $websiteId = $this->option('website') ? (int) $this->option('website') : null;
        $typeFilter = $this->option('type') ? strtolower(trim((string) $this->option('type'))) : null;

        $websiteIds = Website::query()
            ->where('status', 'active')
            ->when($websiteId, fn($q) => $q->where('id', $websiteId))
            ->whereHas('client', function ($cq) use ($clientId) {
                $cq->where('status', 'active')
                    ->when($clientId, fn($q) => $q->where('id', $clientId));
            })
            ->whereHas('integrations', function ($iq) use ($typeFilter) {
                $iq->where('status', 'connected')
                    ->whereRaw("LOWER(integration_type) != 'gtm'")
                    ->when($typeFilter, fn($q) => $q->whereRaw('LOWER(integration_type) = ?', [$typeFilter]));
            })
            ->orderBy('id')
            ->pluck('id');

        if ($websiteIds->isEmpty()) {
            $this->info('No active websites with matching connected integrations found.');
            return self::SUCCESS;
        }

        $totalSites = $websiteIds->count();
        $totalSynced = 0;
        $totalFailed = 0;

        $this->info("Starting immediate sync for {$totalSites} website(s)...");

        foreach ($websiteIds as $index => $wid) {
            if ($typeFilter) {
                $integrations = WebsiteIntegration::query()
                    ->with('website.client')
                    ->where('website_id', (int) $wid)
                    ->where('status', 'connected')
                    ->whereRaw('LOWER(integration_type) = ?', [$typeFilter])
                    ->get();

                $synced = 0;
                $failed = 0;
                foreach ($integrations as $integration) {
                    $res = $syncService->syncIntegration($integration);
                    $res['ok'] ? $synced++ : $failed++;
                }
            } else {
                $res = $syncService->syncWebsite((int) $wid);
                $synced = $res['synced'];
                $failed = $res['failed'];
            }

            $totalSynced += $synced;
            $totalFailed += $failed;

            $this->line(sprintf(
                '[%d/%d] website #%d -> synced=%d, failed=%d',
                $index + 1,
                $totalSites,
                $wid,
                $synced,
                $failed
            ));
        }

        Artisan::call('cache:clear');
        $this->info("Done! Sites: {$totalSites}, Synced: {$totalSynced}, Failed: {$totalFailed}. Cache cleared.");

        return self::SUCCESS;
    }
}
