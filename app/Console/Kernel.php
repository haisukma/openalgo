<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Log;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    // ✅ Tambahkan ini
    protected $commands = [
        \App\Console\Commands\UpdateStocks::class,

        \App\Console\Commands\MdSymbolsSyncCommand::class,
    ];

    protected function schedule(Schedule $schedule)
    {
        $schedule->command('update:stocks')->everyTenMinutes();

        $schedule->call(function () {
            Log::info('Scheduler running...');
        })->everyMinute();




        // Sinkronisasi simbol dari Alpha Vantage
        // Harian: refresh daftar aktif (sesuaikan jam & TZ server)
        $schedule->command('md:symbols:sync active')
            ->dailyAt('06:30')
            ->withoutOverlapping()
            ->onOneServer();

        // Mingguan: sweep delisted 8 hari terakhir
        $schedule->command('md:symbols:sync delisted --window=8')
            ->weeklyOn(6, '07:00') // Sabtu
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->command('company:overview:sync --all --only-active --type=ALL --chunk=30')
            ->dailyAt('01:00')
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground()
            ->sendOutputTo(storage_path('logs/company_overview_sync.log'));

        $schedule->command('queue:work --queue=alpha --stop-when-empty --sleep=1 --backoff=60 --timeout=120 --tries=5')
            ->dailyAt('01:05')
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground()
            ->appendOutputTo(storage_path('logs/queue_alpha_oneshot.log'));
    }

    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
