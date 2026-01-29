<?php
// app/Console/Commands/RunIPO.php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class RunIPO extends Command
{
    protected $signature = 'ipo:run';
    protected $description = 'Jalankan ipocalendar.py';

    public function handle()
    {
        $process = new Process([
            '/var/www/falcon_python/venv/bin/python',
            '/var/www/falcon_python/ipocalendar.py'
        ]);
        $process->run();

        if (!$process->isSuccessful()) {
            $this->error($process->getErrorOutput());
            return 1;
        }

        $this->info($process->getOutput());
        return 0;
    }
}
