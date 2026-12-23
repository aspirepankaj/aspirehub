<?php

namespace App\Console\Commands;

use App\Jobs\SyncClientIntegrationsJob;
use App\Modules\CRM\Clients\Models\Client;
use Illuminate\Console\Command;

class DispatchDailyIntegrationSync extends Command
{
    protected $signature = 'integrations:dispatch-daily-sync
        {--gap=20 : Delay in seconds between each client job}
        {--client= : Optional single client ID to dispatch}
        {--dry-run : Preview queued jobs without dispatching them}';

    protected $description = 'Dispatch staggered background jobs (20s gap per client) to refresh all connected client integrations';

    public function handle(): int
    {
        $gapSeconds = max(1, (int) $this->option('gap'));
        $singleClientId = $this->option('client') ? (int) $this->option('client') : null;
        $dryRun = (bool) $this->option('dry-run');

        $clientIds = Client::query()
            ->where('status', 'active')
            ->when($singleClientId, fn($q) => $q->where('id', $singleClientId))
            ->whereHas('websites', function ($wq) {
                $wq->where('status', 'active')
                    ->whereHas('integrations', fn($iq) => $iq->where('status', 'connected'));
            })
            ->orderBy('id')
            ->pluck('id');

        if ($clientIds->isEmpty()) {
            $this->info('No active clients with connected integrations found.');
            return self::SUCCESS;
        }

        if ($dryRun) {
            $totalWindow = max(0, ($clientIds->count() - 1) * $gapSeconds);
            $this->info("Dry-run: would queue {$clientIds->count()} client(s) with a {$gapSeconds}s gap (total window: {$totalWindow}s).");
            foreach ($clientIds->take(5) as $index => $clientId) {
                $this->line(" - Client #{$clientId} -> delay +" . ($index * $gapSeconds) . "s");
            }
            if ($clientIds->count() > 5) {
                $this->line(' - ... (' . ($clientIds->count() - 5) . ' more)');
            }
            return self::SUCCESS;
        }

        foreach ($clientIds as $index => $clientId) {
            $delaySeconds = $index * $gapSeconds;
            SyncClientIntegrationsJob::dispatch((int) $clientId)
                ->delay(now()->addSeconds($delaySeconds));
        }

        $totalWindow = max(0, ($clientIds->count() - 1) * $gapSeconds);
        $this->info("Queued {$clientIds->count()} client(s) for integration sync with {$gapSeconds}s gap (total window: {$totalWindow}s).");

        return self::SUCCESS;
    }
}
