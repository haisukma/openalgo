<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\Interfaces\CompanyStatisticsServiceInterface;

class CompanyStatisticsController extends Controller
{
    public function __construct(private CompanyStatisticsServiceInterface $svc) {}

    public function show(string $symbol)
    {
        $data = $this->svc->get($symbol);
        return view('alphavantage.company_statistic.show', $data);
    }
}
