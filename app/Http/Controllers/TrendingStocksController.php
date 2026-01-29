<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\TrendingStocksService;

class TrendingStocksController extends Controller
{
    protected $service;

    public function __construct(TrendingStocksService $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        $data = $this->service->getTrendingData();
        return view('trending-stocks.index', compact('data'));
    }
}
