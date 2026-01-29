<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\MdSymbolSyncService;

class MdSymbolsSyncCommand extends Command
{
    protected $signature = 'md:symbols:sync {mode=active} {--date=} {--window=0}';
    protected $description = 'Sync LISTING_STATUS (active | delisted) from Alpha Vantage';

    public function handle(MdSymbolSyncService $svc)
    {
        $mode = $this->argument('mode');
        $date = $this->option('date');
        $window = (int) $this->option('window');

        if ($mode === 'active') {
            $res = $svc->syncActive();
            $this->info("Active sync: added={$res['added']}, updated={$res['updated']}" .
                (isset($res['unchanged']) ? ", unchanged={$res['unchanged']}" : ""));
            return 0;
        }

        if ($mode === 'delisted') {
            $dates = $date
                ? [$date]
                : collect(range(0, max($window, 7)))->map(fn($i) => now()->subDays($i)->toDateString())->all();

            $total = 0;
            foreach ($dates as $d) {
                $n = $svc->syncDelistedByDate($d);
                $this->line("Delisted snapshot {$d}: marked={$n}");
                $total += $n;
            }
            $this->info("Delisted sync total marked={$total}");
            return 0;
        }

        $this->error('Invalid mode. Use active|delisted');
        return 1;
    }
}
