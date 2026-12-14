<?php

namespace App\Console\Commands;

use App\Services\DataForSeoService;
use Illuminate\Console\Command;

class GridFindListingsCommand extends Command
{
    protected $signature = 'grid:find-listings {--name= : Business title} {--near= : Coordinates as lat,lng} {--radius-km=60 : Search radius in km}';

    protected $description = 'Find Google Business listings near coordinates via DataForSEO';

    public function handle(DataForSeoService $dfs): int
    {
        $name = (string) $this->option('name');
        $near = (string) $this->option('near');
        $radiusKm = (int) $this->option('radius-km');

        if ($name === '' || $near === '') {
            $this->error('Both --name and --near are required.');

            return self::FAILURE;
        }

        $res = $dfs->findListings($name, $near, $radiusKm);
        $this->line('cost $' . $res['cost']);

        foreach ($res['items'] as $it) {
            $this->line(implode(' | ', [
                (string) ($it['title'] ?? ''),
                (string) ($it['address'] ?? ''),
                'cid=' . ($it['cid'] ?? ''),
                (string) ($it['latitude'] ?? ''),
                (string) ($it['longitude'] ?? ''),
                (string) ($it['domain'] ?? ''),
                (string) ($it['category'] ?? ''),
                (string) ($it['rating']['votes_count'] ?? ''),
            ]));
        }

        return self::SUCCESS;
    }
}

