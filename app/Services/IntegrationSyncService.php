<?php

namespace App\Services;

use App\Modules\CRM\Clients\Livewire\ManageClients;
use App\Modules\CRM\Websites\Models\Website;
use App\Modules\CRM\Websites\Models\WebsiteIntegration;
use Illuminate\Support\Facades\Log;

class IntegrationSyncService
{
    private const SKIPPED_TYPES = ['gtm'];

    /**
     * Sync all connected integrations across active websites for a single client.
     *
     * @return array{synced: int, failed: int}
     */
    public function syncClient(int $clientId): array
    {
        $websiteIds = Website::query()
            ->where('client_id', $clientId)
            ->where('status', 'active')
            ->pluck('id');

        if ($websiteIds->isEmpty()) {
            return ['synced' => 0, 'failed' => 0];
        }

        $synced = 0;
        $failed = 0;

        foreach ($websiteIds as $websiteId) {
            $res = $this->syncWebsite((int) $websiteId);
            $synced += $res['synced'];
            $failed += $res['failed'];
        }

        return ['synced' => $synced, 'failed' => $failed];
    }

    /**
     * Sync all connected integrations for a single active website.
     *
     * @return array{synced: int, failed: int}
     */
    public function syncWebsite(int $websiteId): array
    {
        $integrations = WebsiteIntegration::query()
            ->with('website.client')
            ->where('website_id', $websiteId)
            ->where('status', 'connected')
            ->get();

        $synced = 0;
        $failed = 0;

        foreach ($integrations as $integration) {
            $type = strtolower((string) $integration->integration_type);
            if (in_array($type, self::SKIPPED_TYPES, true)) {
                continue;
            }

            $result = $this->syncIntegration($integration);
            if ($result['ok']) {
                $synced++;
            } else {
                $failed++;
            }
        }

        return ['synced' => $synced, 'failed' => $failed];
    }

    /**
     * Refresh a single WebsiteIntegration using ManageClients' unified integration handlers.
     *
     * @return array{ok: bool, error: ?string}
     */
    public function syncIntegration(WebsiteIntegration $integration): array
    {
        $integration->loadMissing('website.client');
        $website = $integration->website;
        $client = $website?->client;

        if (!$website || !$client) {
            return ['ok' => false, 'error' => 'Missing website or client relation.'];
        }

        try {
            // Clear any leftover session error from previous iterations in the same worker
            session()->forget('error');

            $component = new ManageClients();
            $component->selectedClientDetailId = (int) $client->id;
            $component->selectedWebsiteId = (int) $website->id;
            $component->refreshIntegration((string) $integration->integration_type);

            $sessionError = session()->pull('error');
            if (!empty($sessionError)) {
                Log::warning("Auto-sync failed for client #{$client->id}, website #{$website->id} ({$integration->integration_type}): {$sessionError}");
                return ['ok' => false, 'error' => (string) $sessionError];
            }

            return ['ok' => true, 'error' => null];
        } catch (\Throwable $e) {
            Log::error("Auto-sync exception for client #{$client->id}, website #{$website->id} ({$integration->integration_type}): " . $e->getMessage());
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}
