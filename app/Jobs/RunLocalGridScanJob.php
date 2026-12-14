<?php

namespace App\Jobs;

use App\Modules\CRM\LocalGrid\Models\LocalGridConfig;
use App\Modules\CRM\LocalGrid\Models\LocalGridRun;
use App\Services\LocalGrid\LocalGridScannerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class RunLocalGridScanJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public int $tries = 1;

    public function __construct(
        public int $runId,
    ) {}

    public function handle(LocalGridScannerService $scanner): void
    {
        $run = LocalGridRun::find($this->runId);
        if (!$run) {
            return;
        }

        $config = LocalGridConfig::find($run->grid_config_id);
        if (!$config) {
            $run->update(['status' => 'failed', 'error_message' => 'Grid configuration not found.']);
            return;
        }

        try {
            if (empty($run->task_ids)) {
                $run = $scanner->postTasks($config, $run);
            }
            $scanner->collectResults($config, $run);
        } catch (Throwable $e) {
            Log::error('RunLocalGridScanJob failed: ' . $e->getMessage(), ['run_id' => $this->runId]);
            $run->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}
