<?php

namespace App\Console\Commands;

use App\Services\DataForSeoService;
use Illuminate\Console\Command;

class GridFindMapsCommand extends Command
{
    protected $signature = 'grid:find-maps {--query= : Maps search query} {--at= : Coordinates as lat,lng} {--zoom=12 : Map zoom level}';

    protected $description = 'Search Google Maps live at coordinates via DataForSEO';

    public function handle(DataForSeoService $dfs): int
    {
        $query = (string) $this->option('query');
        $at = (string) $this->option('at');
        $zoom = (int) $this->option('zoom');

        if ($query === '' || $at === '') {
            $this->error('Both --query and --at are required.');

            return self::FAILURE;
        }

        $res = $dfs->findMaps($query, $at, $zoom);
        $this->line('cost $' . $res['cost']);

        foreach ($res['items'] as $it) {
            $this->line(implode(' | ', [
                (string) ($it['rank_group'] ?? ''),
                (string) ($it['title'] ?? ''),
                (string) ($it['address'] ?? ''),
                'cid=' . ($it['cid'] ?? ''),
                (string) ($it['latitude'] ?? ''),
                (string) ($it['longitude'] ?? ''),
                (string) ($it['domain'] ?? ''),
                (string) ($it['category'] ?? ''),
            ]));
        }

        return self::SUCCESS;
    }
}

