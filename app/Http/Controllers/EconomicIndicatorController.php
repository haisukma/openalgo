<?php

namespace App\Http\Controllers;

use App\Services\EconomicIndicatorService;

class EconomicIndicatorController extends Controller
{
    protected EconomicIndicatorService $service;

    public function __construct(EconomicIndicatorService $service)
    {
        $this->service = $service;
    }

    public function dashboard()
    {
        $data = $this->service->getIndicators();

        return view('economicdashboard.economic', $data);
    }
}
