<?php

namespace App\Console\Commands;

use App\Services\LocalGridService;
use Illuminate\Console\Command;

class GridBuildCommand extends Command
{
    protected $signature = 'grid:build {meta : Path to meta.json} {output : Output HTML file path}';

    protected $description = 'Build standalone Aspire-branded HTML dashboard';

    public function handle(LocalGridService $grids): int
    {
        $res = $grids->buildStandaloneHtml(
            (string) $this->argument('meta'),
            (string) $this->argument('output')
        );

        $this->line(sprintf('built %s %.1f MB', $res['path'], $res['bytes'] / 1e6));

        return self::SUCCESS;
    }
}

