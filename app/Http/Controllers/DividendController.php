<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MdSymbol;

class DividendController extends Controller
{
    public function index()
    {
        return view('dividendcalculator.index');
    }

    public function calculate(Request $request)
    {
        // Validasi input
        $validated = $request->validate([
            'symbol' => 'nullable|string',
            'share_price' => 'required|numeric|min:0',
            'shares' => 'required|numeric|min:0',
            'investment_amount' => 'nullable|numeric|min:0',
            'years' => 'required|integer|min:1|max:100',
            'yield' => 'required|numeric|min:0|max:100',
            'frequency' => 'required|in:1,4,12',
            'annual_contribution' => 'nullable|numeric|min:0',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'dividend_increase' => 'nullable|numeric|min:0',
            'price_increase' => 'nullable|numeric|min:0',
            'drip' => 'required|in:0,1',
        ]);

        // Ambil simbol dari database
        $symbolInput = strtoupper($request->input('symbol'));
        $symbol = MdSymbol::where('symbol', $symbolInput)->first();

        // Ambil dividend yield
        $yield = $symbol?->overview?->dividend_yield ?? ($request->input('yield') / 100);

        $sharePrice = (float)$request->input('share_price');
        $shares = (float)$request->input('shares');
        $years = (int)$request->input('years');
        $annualContribution = (float)$request->input('annual_contribution');
        $withDrip = (bool)$request->input('drip');

        // Hitung INVESTMENT AMOUNT
        $investment_amount = (float) ($request->input('investment_amount') ?? 0);
        if ($investment_amount <= 0) {
            $investment_amount = $sharePrice * $shares;
        }

        // Tambahan faktor baru:
        $expectedAnnualDividendIncrease = (float)$request->input('dividend_increase') / 100;
        $expectedAnnualSharePriceIncrease = (float)$request->input('price_increase') / 100;
        $taxRate = (float)$request->input('tax_rate') / 100;

        $rows = [];
        $currentShares = $shares;
        $currentSharePrice = $sharePrice;
        $currentYield = $yield;

        // Hitung berdasarkan frequency (bulanan/kuartalan/tahunan)
        $frequency = (int)$request->input('frequency', 1); // 1=annual, 4=quarterly, 12=monthly

        for ($i = 1; $i <= $years; $i++) {
            // Hitung dividend berdasarkan frequency
            $annualDividendPerShare = $currentSharePrice * $currentYield;
            $periodDividendPerShare = $annualDividendPerShare / $frequency;
            
            $annualDividendTotalGross = $annualDividendPerShare * $currentShares;
            $periodDividendTotalGross = $annualDividendTotalGross / $frequency;

            // kurangi pajak dividen kalau ada
            $annualDividendTotalNet = $annualDividendTotalGross * (1 - $taxRate);
            $periodDividendTotalNet = $annualDividendTotalNet / $frequency;

            // beli saham dari kontribusi tahunan (distribusi sesuai frequency)
            if ($annualContribution > 0) {
                $periodContribution = $annualContribution / $frequency;
                $additionalSharesFromContribution = $periodContribution / $currentSharePrice;
                $currentShares += $additionalSharesFromContribution;
            }

            // reinvestasi dividen
            if ($withDrip) {
                $additionalSharesFromDividend = $periodDividendTotalNet / $currentSharePrice;
                $currentShares += $additionalSharesFromDividend;
            }

            $rows[] = [
                'year' => $i,
                'share_price' => number_format($currentSharePrice, 2),
                'shares_owned' => number_format($currentShares, 2),
                'annual_dividend_per_share' => number_format($annualDividendPerShare, 2),
                'period_dividend_per_share' => number_format($periodDividendPerShare, 4),
                'annual_dividend_total_gross' => number_format($annualDividendTotalGross, 2),
                'annual_dividend_total_net' => number_format($annualDividendTotalNet, 2),
                'period_dividend_total_net' => number_format($periodDividendTotalNet, 2),
            ];

            // update faktor untuk tahun berikutnya
            $currentSharePrice *= (1 + $expectedAnnualSharePriceIncrease);
            $currentYield *= (1 + $expectedAnnualDividendIncrease);
        }

        return response()->json([
            'success' => true,
            'investment_amount' => number_format($investment_amount, 2), // TAMBAHKAN INI
            'annual_dividend_per_share' => number_format($sharePrice * $yield, 2),
            'frequency' => $frequency,
            'table' => $rows,
        ]);
    }
}