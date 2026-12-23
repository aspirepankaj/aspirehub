<?php

namespace App\Jobs;

use App\Services\IntegrationSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncClientIntegrationsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 180;

    public function __construct(public int $clientId)
    {
    }

    public function handle(IntegrationSyncService $syncService): void
    {
        $result = $syncService->syncClient($this->clientId);

        Log::info("SyncClientIntegrationsJob completed for client #{$this->clientId}: synced={$result['synced']}, failed={$result['failed']}");
    }
}
