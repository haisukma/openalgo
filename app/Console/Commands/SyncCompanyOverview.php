<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Jobs\SyncCompanyOverviewJob;

class SyncCompanyOverview extends Command
{
    protected $signature = 'company:overview:sync
        {symbols?* : Daftar simbol (IBM AAPL MSFT)}
        {--all : Ambil dari md_symbols}
        {--type=Stock : Filter asset_type (Stock|ETF|ALL)}
        {--exchange= : Comma list exchange (NASDAQ,NYSE)}
        {--only-active : Hanya status=Active & delisting_date NULL}
        {--chunk=50 : Banyaknya per batch enqueue/eksekusi}
        {--sync : Jalankan langsung (tanpa queue worker)}
        {--queue=alpha : Nama antrean saat mode queue}
        {--sleep=0 : Delay (detik, boleh nilai pecahan) antar simbol (khusus --sync)}
        {--throttle-per-minute=0 : Batasi request/menit (khusus --sync; 0 = nonaktif)}
        {--limit=0 : Maksimal jumlah simbol yang diproses (0 = semua)}';

    protected $description = 'Sinkron Company Overview dari Alpha ke DB lokal';

    public function handle(): int
    {
        // Ambil parameter/opsi
        $useSync   = (bool) $this->option('sync');
        $queue     = (string) ($this->option('queue') ?: 'alpha');
        $chunk     = max(1, (int) $this->option('chunk'));
        $sleepSec  = (float) $this->option('sleep');
        $tpm       = (int) $this->option('throttle-per-minute');
        $limit     = (int) $this->option('limit');

        // Hitung interval antar request (mode sync)
        $intervalSec = $this->computeIntervalSeconds($sleepSec, $tpm);

        // Kumpulkan simbol: dari argumen langsung ATAU dari DB (mode --all)
        $symbols = $this->collectSymbols($limit);

        if ($symbols->isEmpty()) {
            $this->warn('Tidak ada simbol untuk disinkron.');
            return self::INVALID;
        }

        // Progress bar
        $total = $symbols->count();
        $bar   = $this->output->createProgressBar($total);
        $bar->start();

        $processed = 0;

        // Eksekusi/enqueue per-chunk
        $symbols->chunk($chunk)->each(function (Collection $batch) use (
            $useSync,
            $queue,
            $bar,
            &$processed,
            $intervalSec
        ) {
            foreach ($batch as $sym) {
                $job = new SyncCompanyOverviewJob(strtoupper($sym));

                if ($useSync) {
                    // Jalankan langsung (blocking)
                    // Catatan: biarkan helper yang sudah kamu pakai agar kompatibel.
                    dispatch_sync($job);

                    // Throttle antar simbol bila diperlukan
                    if ($intervalSec > 0) {
                        usleep((int) round($intervalSec * 1_000_000));
                    }
                } else {
                    // Masukkan ke antrean yang dipilih
                    dispatch($job)->onQueue($queue);
                }

                $processed++;
                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine();

        $mode = $useSync ? 'Selesai (sync)' : "Queued {$processed} simbol ke antrean '{$queue}'";
        $this->info($useSync ? "{$mode}." : $mode);

        return self::SUCCESS;
    }

    /**
     * Ambil daftar simbol dari argumen CLI atau dari DB ketika --all.
     * Terapkan filter (type/exchange/only-active) dan LIMIT di level SQL.
     */
    private function collectSymbols(int $limit): Collection
    {
        $symbols = collect($this->argument('symbols'));

        if (! $this->option('all')) {
            // Mode manual: user tulis simbol di argumen
            // Normalisasi, buang kosong, unik, dsb.
            return $symbols
                ->map(fn($s) => strtoupper(trim($s)))
                ->filter()
                ->unique()
                ->values();
        }

        // Mode --all: bangun query dari md_symbols
        $q = DB::table('md_symbols')->select('symbol');

        if ($this->option('only-active')) {
            $q->where('status', 'Active')->whereNull('delisting_date');
        }

        // Map type (input CLI) ke nilai di DB
        $type = $this->resolveDbAssetType($this->option('type') ?? 'Stock');
        if ($type !== 'ALL') {
            $q->where('asset_type', $type); // 'Stock' atau 'ETF'
        }

        // Filter exchange kalau ada
        $exchanges = $this->parseExchangeList($this->option('exchange'));
        if (!empty($exchanges)) {
            $q->whereIn('exchange', $exchanges);
        }

        // Terapkan LIMIT di SQL agar hemat memori/tepat jumlah
        if ($limit > 0) {
            $q->limit($limit);
        }

        return $q->orderBy('symbol')
            ->pluck('symbol')
            ->map(fn($s) => strtoupper(trim($s)))
            ->filter()
            ->unique()
            ->values();
    }

    /**
     * Ubah input --type menjadi nilai yang sesuai dengan kolom di DB.
     * Mendukung: Stock | ETF | ALL (case-insensitive).
     */
    private function resolveDbAssetType(string $optType): string
    {
        $map = [
            'STOCK' => 'Stock',
            'ETF'   => 'ETF',
            'ALL'   => 'ALL',
        ];
        $key = strtoupper(trim($optType));
        return $map[$key] ?? 'Stock';
    }

    /**
     * Parse daftar exchange dari string "NASDAQ,NYSE" menjadi array ['NASDAQ','NYSE'].
     */
    private function parseExchangeList(?string $csv): array
    {
        if (! $csv) return [];
        return collect(explode(',', $csv))
            ->map(fn($v) => strtoupper(trim($v)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Hitung interval (detik) antar request untuk mode --sync.
     * - Jika throttle-per-minute > 0 → 60 / tpm
     * - Jika tidak, pakai --sleep
     */
    private function computeIntervalSeconds(float $sleepSec, int $tpm): float
    {
        if ($tpm > 0) {
            return 60.0 / max(1, $tpm);
        }
        return max(0.0, $sleepSec);
    }
}
