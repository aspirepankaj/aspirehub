<?php

namespace App\Jobs;

use App\Services\IntegrationSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncWebsiteBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 300;

    /**
     * @param  array<int, int>  $websiteIds
     * @param  array<int, array<int, int>>  $remainingBatches
     */
    public function __construct(
        public array $websiteIds,
        public array $remainingBatches = [],
        public int $gapSeconds = 120,
        public int $batchNumber = 1,
        public int $totalBatches = 1
    ) {
    }

    public function handle(IntegrationSyncService $syncService): void
    {
        $synced = 0;
        $failed = 0;

        try {
            foreach ($this->websiteIds as $websiteId) {
                try {
                    $result = $syncService->syncWebsite((int) $websiteId);
                    $synced += $result['synced'];
                    $failed += $result['failed'];
                } catch (\Throwable $e) {
                    $failed++;
                    Log::error("SyncWebsiteBatchJob error on website #{$websiteId}: " . $e->getMessage());
                }
            }

            Log::info(sprintf(
                'SyncWebsiteBatchJob batch %d/%d completed (websites: %s): synced=%d, failed=%d',
                $this->batchNumber,
                $this->totalBatches,
                implode(',', $this->websiteIds),
                $synced,
                $failed
            ));
        } finally {
            if (app()->runningInConsole()) {
                @set_time_limit(0);
            }
            $this->dispatchNextBatch();
        }
    }

    private function dispatchNextBatch(): void
    {
        if (empty($this->remainingBatches)) {
            Log::info("SyncWebsiteBatchJob: all {$this->totalBatches} batch(es) finished.");
            return;
        }

        $nextBatch = array_shift($this->remainingBatches);
        if (empty($nextBatch)) {
            return;
        }

        self::dispatch(
            $nextBatch,
            $this->remainingBatches,
            $this->gapSeconds,
            $this->batchNumber + 1,
            $this->totalBatches
        )->delay(now()->addSeconds(max(1, $this->gapSeconds)));
    }
}
