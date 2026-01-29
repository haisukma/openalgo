<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\CompanyMetricsService;

class CompanyMetricsController extends Controller
{
    public function __construct(private CompanyMetricsService $svc) {}

    public function statistics(string $symbol)
    {
        $data = $this->svc->statistics($symbol);
        $data['active_tab'] = 'statistics';
        return view('alphavantage.company_statistic.statistics', $data);
    }

    public function marketCap(string $symbol)
    {
        $data = $this->svc->marketCap($symbol);
        $data['active_tab'] = 'marketcap';
        return view('alphavantage.company_statistic.market_cap', $data);
    }

    public function revenue(string $symbol)
    {
        $data = $this->svc->revenue($symbol);
        $data['active_tab'] = 'revenue';
        return view('alphavantage.company_statistic.revenue', $data);
    }
}
