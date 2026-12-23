<?php

namespace App\Console\Commands;

use App\Jobs\SyncWebsiteBatchJob;
use App\Modules\CRM\Websites\Models\Website;
use Illuminate\Console\Command;

class DispatchDailyIntegrationSync extends Command
{
    protected $signature = 'integrations:dispatch-daily-sync
        {--batch=4 : Number of websites per batch job}
        {--gap=120 : Delay in seconds after each batch finishes before the next batch starts}
        {--client= : Optional single client ID to dispatch}
        {--dry-run : Preview batches without dispatching them}';

    protected $description = 'Dispatch chained website batches (4 websites per batch, 2 min gap after each batch finishes) to refresh connected integrations';

    public function handle(): int
    {
        $batchSize = max(1, (int) $this->option('batch'));
        $gapSeconds = max(1, (int) $this->option('gap'));
        $singleClientId = $this->option('client') ? (int) $this->option('client') : null;
        $dryRun = (bool) $this->option('dry-run');

        $websiteIds = Website::query()
            ->where('status', 'active')
            ->whereHas('client', function ($cq) use ($singleClientId) {
                $cq->where('status', 'active')
                    ->when($singleClientId, fn($q) => $q->where('id', $singleClientId));
            })
            ->whereHas('integrations', function ($iq) {
                $iq->where('status', 'connected')
                    ->whereRaw("LOWER(integration_type) != 'gtm'");
            })
            ->orderBy('client_id')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->values()
            ->all();

        if (empty($websiteIds)) {
            $this->info('No active websites with connected integrations found.');
            return self::SUCCESS;
        }

        $batches = array_chunk($websiteIds, $batchSize);
        $totalWebsites = count($websiteIds);
        $totalBatches = count($batches);
        $estimatedGapMinutes = round((max(0, $totalBatches - 1) * $gapSeconds) / 60, 1);

        if ($dryRun) {
            $this->info("Dry-run: {$totalWebsites} website(s) split into {$totalBatches} batch(es) of up to {$batchSize} website(s), {$gapSeconds}s gap after each batch (~{$estimatedGapMinutes} min total gap).");
            foreach (array_slice($batches, 0, 5) as $index => $batch) {
                $num = $index + 1;
                $when = $index === 0 ? 'starts immediately' : "+{$gapSeconds}s after batch #{$index} finishes";
                $this->line(" - Batch #{$num}: websites [" . implode(', ', $batch) . "] ({$when})");
            }
            if ($totalBatches > 5) {
                $this->line(' - ... (' . ($totalBatches - 5) . ' more batch(es))');
            }
            return self::SUCCESS;
        }

        $firstBatch = array_shift($batches);
        SyncWebsiteBatchJob::dispatch($firstBatch, $batches, $gapSeconds, 1, $totalBatches);

        $this->info("Dispatched batch 1/{$totalBatches} ({$totalWebsites} total website(s), {$batchSize}/batch, {$gapSeconds}s chained gap).");

        return self::SUCCESS;
    }
}
