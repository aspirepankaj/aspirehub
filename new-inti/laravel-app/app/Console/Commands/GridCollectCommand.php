<?php

namespace App\Console\Commands;

use App\Services\LocalGridService;
use Illuminate\Console\Command;

class GridCollectCommand extends Command
{
    protected $signature = 'grid:collect {run_dir : Path to run directory containing scan_state.json}';

    protected $description = 'Collect DataForSEO scan results and build report_data.json';

    public function handle(LocalGridService $grids): int
    {
        $res = $grids->collect(
            (string) $this->argument('run_dir'),
            fn (string $msg) => $this->line($msg)
        );

        $out = $res['report'];
        $n = count($out['pins']);
        $tc = null;
        foreach ($out['comps'] as $c) {
            if ($c['target']) {
                $tc = $c;
                break;
            }
        }

        $this->line(sprintf(
            '%s: avg rank %.2f, 3-pack %d/%d, #1 %d, center pin on listing: %s',
            $out['location'],
            $out['metrics']['atrp'],
            (int) round($out['metrics']['solv'] * $n / 100),
            $n,
            $out['metrics']['top1'],
            $res['center_on_listing'] ? 'True' : 'False'
        ));

        for ($r = 0; $r < (int) $out['rows']; $r++) {
            $cells = [];
            foreach ($out['pins'] as $p) {
                if ((int) $p['row'] === $r) {
                    $cells[] = str_pad((string) ($tc['ranks'][$p['id']] ?? '20+'), 4, ' ', STR_PAD_LEFT);
                }
            }
            $this->line('   ' . implode(' ', $cells));
        }

        foreach (array_slice($out['comps'], 0, 5) as $c2) {
            $this->line(sprintf(
                '   %6.2f  %-50s  | %s (%s)  %.2f mi  | %s',
                $c2['atrp'],
                substr((string) $c2['name'], 0, 50),
                (string) ($c2['rating'] ?? ''),
                (string) ($c2['votes'] ?? ''),
                $c2['dist'],
                (string) ($c2['category'] ?? '')
            ));
        }

        return self::SUCCESS;
    }
}

