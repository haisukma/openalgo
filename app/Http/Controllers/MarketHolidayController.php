<?php

namespace App\Http\Controllers;

use App\Services\MarketHolidayService;

class MarketHolidayController extends Controller
{
    protected $service;

    public function __construct(MarketHolidayService $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        $data = $this->service->getGroupedHolidays();

        return view('marketholiday.index', ['data' => $data]);
    }
}
