<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Interfaces\CompanyFinancialsServiceInterface;

class CompanyFinancialsController extends Controller
{
    public function __construct(private CompanyFinancialsServiceInterface $svc) {}

    public function show(Request $request, string $symbol)
    {
        $period = $request->get('period', 'annual'); // annual | quarterly
        $symbol = strtoupper($symbol);

        // Ambil data mentah (sudah dinormalisasi di Service)
        ['is' => $income, 'bs' => $balance, 'cf' => $cashflow, 'ratios' => $ratios]
            = $this->svc->fetchAll($symbol, $period);

        // Susun kolom tahun (urut terbaru → lama)
        $years = collect($income)->pluck('fiscalDateEnding')->map(fn($d) => \Carbon\Carbon::parse($d)->format('Y'))->all();

        return view('alphavantage.company_financial.show', compact(
            'symbol',
            'period',
            'income',
            'balance',
            'cashflow',
            'ratios',
            'years'
        ));
    }
}
