<?php
// app/Http/Controllers/Company/CompanyChartController.php
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CompanyChartController extends Controller
{
    public function show(Request $request, string $symbol)
    {
        // Jika user sudah memberi "NASDAQ:AAPL" biarkan apa adanya
        if (str_contains($symbol, ':')) {
            $tvSymbol = $symbol;
        } else {
            // Contoh: ambil exchange dari DB kamu (md_symbols/md_company_overviews)
            // Di sini minimal contoh sederhana: coba dari query ?ex=NASDAQ, kalau tidak ada → fallback "NASDAQ"
            $exchange = $request->string('ex')->trim() ?: 'NASDAQ';

            // Normalisasi beberapa exchange umum ke format TradingView
            $exchange = $this->mapExchangeToTV($exchange);

            $tvSymbol = "{$exchange}:{$symbol}";
        }

        // Optional: inject berita terkait kalau kamu punya
        $articles = []; // atau ambil dari service kamu

        return view('alphavantage.company_chart.show', [
            'symbol'   => $symbol,
            'tvSymbol' => $tvSymbol,
            'articles' => $articles,
        ]);
    }

    private function mapExchangeToTV(string $ex): string
    {
        $ex = strtoupper($ex);

        // Pemetaan cepat yang umum dipakai
        $map = [
            'NASDAQ' => 'NASDAQ',
            'NSDQ'   => 'NASDAQ',
            'XNAS'   => 'NASDAQ',

            'NYSE'   => 'NYSE',
            'XNYS'   => 'NYSE',

            'AMEX'   => 'AMEX',
            'XASE'   => 'AMEX',

            // Tambahkan sesuai kebutuhanmu (ARCA, TSX, LSE, HKEX, IDX, dll)
            'ARCA'   => 'ARCA',
            'XTSE'   => 'TSX',
            'TSX'    => 'TSX',
            'XLON'   => 'LSE',
            'LSE'    => 'LSE',
            'XHKG'   => 'HKEX',
            'HKEX'   => 'HKEX',
            'XIDX'   => 'IDX',
            'IDX'    => 'IDX',
        ];

        return $map[$ex] ?? $ex;
    }
}
