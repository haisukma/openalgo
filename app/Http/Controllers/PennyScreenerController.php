<?php

namespace App\Http\Controllers;

use App\Services\Interfaces\PennyScreenerServiceInterface;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;

class PennyScreenerController extends Controller
{
    protected $service;

    public function __construct(PennyScreenerServiceInterface $service)
    {
        $this->service = $service;
    }

    //  View untuk halaman Blade
    public function index(): View
    {
       $stockData = $this->service->getPennyStocks();
        
        return view('pennystock.index', compact('stockData'));
    }

    //  Endpoint API (opsional, tetap bisa digunakan)
    public function getPennyStocks(): JsonResponse
    {
        try {
            $data = $this->service->getPennyStocks();
            return response()->json(['data' => $data], 200);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
