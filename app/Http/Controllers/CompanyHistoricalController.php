<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\Interfaces\CompanyOverviewServiceInterface;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompanyHistoricalController extends Controller
{
    public function __construct(
        private readonly CompanyOverviewServiceInterface $service
    ) {}

    public function show(Request $request, string $symbol)
    {
        $symbol = strtoupper($symbol);
        abort_unless(preg_match('/^[A-Z.\-]{1,10}$/', $symbol), 404);

        $range = strtoupper((string)$request->get('range', '1Y'));

        // 1) Ambil full dulu (agar RV 60D valid), lalu filter berdasarkan range
        $all   = $this->service->getHistoricalPrices($symbol, 'full');
        $start = $this->rangeStart($range);
        $rows  = $start
            ? array_values(array_filter($all, fn($r) => ($r['date'] ?? '') >= $start))
            : $all;

        // 2) Per halaman adaptif (tanpa parameter)
        $total   = count($rows);
        $perPage = $this->adaptivePer($range, $total);   // <— KUNCI
        $page    = max(1, (int)$request->integer('page', 1));
        $offset  = ($page - 1) * $perPage;

        // 3) Slice data untuk tampilan
        $pageRows = array_slice($rows, $offset, $perPage);

        // 4) Flag pager (kalau total <= perPage, pager disembunyikan)
        $hasPrev = $page > 1;
        $hasNext = $offset + $perPage < $total;

        return view('alphavantage.company_historical_price.show', [
            'symbol'  => $symbol,
            'rows'    => $pageRows,
            'total'   => $total,
            'page'    => $page,
            'per'     => $perPage,        // boleh dipakai untuk info “x–y of total”
            'range'   => $range,
            'hasPrev' => $hasPrev,
            'hasNext' => $hasNext,
            'showPager' => $total > $perPage, // untuk sembunyikan pager di Blade
        ]);
    }

    public function exportCsv(Request $request, string $symbol): StreamedResponse
    {
        $symbol = strtoupper($symbol);
        $range  = strtoupper((string)$request->get('range', '1Y'));

        $all   = $this->service->getHistoricalPrices($symbol, 'full');
        $start = $this->rangeStart($range);
        $rows  = $start
            ? array_values(array_filter($all, fn($r) => ($r['date'] ?? '') >= $start))
            : $all;

        $filename = sprintf('%s_historical_%s.csv', $symbol, $range);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Open', 'High', 'Low', 'Close', 'Adj Close', '% Change', 'Volume', 'Relative Volume']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['date'] ?? '',
                    $this->nf($r['open']  ?? null, 2),
                    $this->nf($r['high']  ?? null, 2),
                    $this->nf($r['low']   ?? null, 2),
                    $this->nf($r['close'] ?? null, 2),
                    $this->nf($r['adj']   ?? null, 2),
                    is_null($r['%chg'] ?? null) ? '' : $this->nf($r['%chg'], 2),
                    (int)($r['volume'] ?? 0),
                    is_null($r['rv'] ?? null)   ? '' : $this->nf($r['rv'], 2),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function rangeStart(string $range): ?string
    {
        return match ($range) {
            '1M' => now()->subMonthsNoOverflow(1)->toDateString(),
            '3M' => now()->subMonthsNoOverflow(3)->toDateString(),
            '6M' => now()->subMonthsNoOverflow(6)->toDateString(),
            'YTD' => now()->startOfYear()->toDateString(),
            '1Y' => now()->subYear()->toDateString(),
            'MAX' => null,
            default => now()->subYear()->toDateString(),
        };
    }

    /**
     * Atur “per halaman” otomatis berdasarkan range & ukuran data.
     * - Range pendek: tampilkan semua (tanpa pager)
     * - Range menengah: batasi agar tetap ringan
     * - MAX: batasi lebih ketat & aktifkan pager
     */
    private function adaptivePer(string $range, int $total): int
    {
        return match ($range) {
            // biasanya ≤ ~22 / ~66 trading days → tampilkan semua
            '1M' => min($total, 200),
            '3M' => min($total, 300),
            // menengah
            '6M' => min($total, 300),
            'YTD' => min($total, 350),
            '1Y' => min($total, 400),
            // MAX bisa ribuan → bagi per halaman
            'MAX' => min(max(250, (int)ceil($total / 4)), 500),
            default => min($total, 300),
        };
    }

    private function nf($n, int $dec = 2): string
    {
        if (!is_numeric($n)) return '';
        return number_format((float)$n, $dec, '.', '');
    }
}
