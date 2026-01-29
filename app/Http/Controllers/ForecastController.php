<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Http;

class ForecastController extends Controller
{
    public function json($symbol)
    {
        $response = Http::post('http://localhost:8000/advanced_forecast', [
            'symbol' => "NASDAQ:" . $symbol,
            'lookback' => 60,
            'epochs' => 50,
            'use_hybrid' => true
        ]);

        if ($response->successful()) {
            return $response->json();
        } else {
            return response()->json([
                'error' => 'Failed to fetch forecast data'
            ], $response->status());
        }
    }
}
