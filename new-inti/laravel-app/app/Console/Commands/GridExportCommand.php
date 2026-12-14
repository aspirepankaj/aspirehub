<?php

namespace App\Console\Commands;

use App\Services\LocalGridService;
use Illuminate\Console\Command;

class GridExportCommand extends Command
{
    protected $signature = 'grid:export {meta : Path to meta.json} {output_folder : Output folder for CSV files}';

    protected $description = 'Export pins.csv, locations.csv, and competitors.csv';

    public function handle(LocalGridService $grids): int
    {
        $written = $grids->exportCsv(
            (string) $this->argument('meta'),
            (string) $this->argument('output_folder')
        );

        foreach ($written as $info) {
            $this->line(sprintf('wrote %s %d rows', $info['path'], $info['rows']));
        }

        return self::SUCCESS;
    }
}

