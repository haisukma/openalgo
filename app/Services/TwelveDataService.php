<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class TwelveDataService
{
    protected $baseUrl = 'https://api.twelvedata.com';

    public function getStockPrice($symbol)
    {
        $response = Http::get("{$this->baseUrl}/price", [
            'symbol' => $symbol,
            'apikey' => config('services.twelvedata.key'),
        ]);

        if ($response->successful()) {
            return $response->json()['price'];
        }

        return null;
    }
}
