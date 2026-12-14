<?php

namespace App\Console\Commands;

use App\Services\DataForSeoService;
use Illuminate\Console\Command;

class GridBalanceCommand extends Command
{
    protected $signature = 'grid:balance';

    protected $description = 'Check DataForSEO account balance';

    public function handle(DataForSeoService $dfs): int
    {
        $balance = $dfs->balance();
        $this->line(sprintf('DataForSEO balance: $%.2f', $balance));

        return self::SUCCESS;
    }
}

