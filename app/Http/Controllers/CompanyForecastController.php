<?php

namespace App\Http\Controllers;

use App\Services\Interfaces\CompanyOverviewServiceInterface;
use App\Services\Interfaces\CompanyEarningsServiceInterface;
use App\Services\Interfaces\PriceFeedServiceInterface;

class CompanyForecastController extends Controller
{
    public function __construct(
        protected CompanyOverviewServiceInterface $overview,
        protected CompanyEarningsServiceInterface $earnings,
        protected PriceFeedServiceInterface $priceFeed
    ) {}
    public function show(string $symbol)
    {
        $symbol = strtoupper($symbol);

        // Overview (Alpha Vantage)
        $ov = $this->overview->getOverview($symbol) ?? [];

        $target = (float) ($ov['AnalystTargetPrice'] ?? 0.0);
        $high52 = (float) ($ov['52WeekHigh'] ?? 0.0);
        $low52  = (float) ($ov['52WeekLow']  ?? 0.0);

        // Harga terkini & series ~1 tahun
        $latest = $this->priceFeed->latestClose($symbol);
        $series = $this->priceFeed->seriesDaily($symbol, 252); // 252 hari bursa ~ 1 tahun

        // Hitung upside
        $upside = ($latest && $target)
            ? round((($target - $latest) / $latest) * 100, 2)
            : null;

        // Analyst Ratings
        $ratings = [
            'strongBuy'  => (int) ($ov['AnalystRatingStrongBuy']  ?? 0),
            'buy'        => (int) ($ov['AnalystRatingBuy']        ?? 0),
            'hold'       => (int) ($ov['AnalystRatingHold']       ?? 0),
            'sell'       => (int) ($ov['AnalystRatingSell']       ?? 0),
            'strongSell' => (int) ($ov['AnalystRatingStrongSell'] ?? 0),
        ];
        $totalRatings = array_sum($ratings);
        $buyTotal  = $ratings['strongBuy'] + $ratings['buy'];
        $sellTotal = $ratings['sell'] + $ratings['strongSell'];

        // Earnings (EPS) → 8 kuartal terakhir
        $earn = $this->earnings->getEarningsPageData($symbol) ?? [];
        $eps = collect($earn['quarterly'] ?? [])
        ->sortBy('fiscalDateEnding')
        ->reverse()->take(8)->reverse()
        ->values()
        ->map(fn($r) => [
            'q'        => $r['fiscalDateEnding'] ?? '',
            'actual'   => isset($r['reportedEPS'])  ? (float) $r['reportedEPS']  : null,
            'estimate' => isset($r['estimatedEPS']) ? (float) $r['estimatedEPS'] : null,
        ])
        ->all();

        return view('alphavantage.company_forecast.show', compact(
            'symbol',
            'target',
            'high52',
            'low52',
            'latest',
            'upside',
            'series',
            'eps',
            'ratings',
            'totalRatings',
            'buyTotal',
            'sellTotal'
        ) + [
            'company'   => $ov['Name'] ?? $symbol,
            'activeTab' => 'analyst',
        ]);
    }
}
