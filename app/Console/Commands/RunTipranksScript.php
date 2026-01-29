<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class RunTipranksScript extends Command
{
    protected $signature = 'run:tipranks-script';
    protected $description = 'Menjalankan skrip Python untuk mengambil data TipRanks';

    public function handle()
    {
        $python = '/usr/bin/python3'; // Sesuaikan dengan lokasi python kamu
        $script = base_path('app/falcon/tipranks_script.py'); // Pastikan nama file sesuai

        $this->info("Menjalankan skrip Python...");

        exec("$python $script", $output, $status);

        if ($status === 0) {
            $this->info("✅ Skrip berhasil dijalankan.");
        } else {
            $this->error("❌ Gagal menjalankan skrip. Status code: $status");
        }
    }
}
