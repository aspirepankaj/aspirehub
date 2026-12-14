<?php

namespace App\Console\Commands;

use App\Services\LocalGridService;
use Illuminate\Console\Command;

class GridScanCommand extends Command
{
    protected $signature = 'grid:scan {config : Path to config.json}';

    protected $description = 'Post 25-pin Google Maps scan tasks to DataForSEO';

    public function handle(LocalGridService $grids): int
    {
        $res = $grids->scan(
            (string) $this->argument('config'),
            fn (string $msg) => $this->line($msg)
        );

        $this->line(sprintf('posted %d of %d', $res['posted'], $res['total']));

        return $res['stopped_error'] ? self::FAILURE : self::SUCCESS;
    }
}

