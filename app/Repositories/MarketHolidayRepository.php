<?php

namespace App\Repositories;

use Illuminate\Support\Facades\Http;

class MarketHolidayRepository
{
    protected $apiToken;
    protected $apiUrl;

    public function __construct()
    {
        $this->apiToken = 'd2r75ihr01qlk22s04r0d2r75ihr01qlk22s04rg'; 
        $this->apiUrl = 'https://finnhub.io/api/v1/stock/market-holiday';
    }

    /**
     * Ambil data market holiday dari Finnhub API
     *
     * @param string $exchange
     * @return array
     */
    public function fetchHolidays(string $exchange = 'US'): array
    {
        $response = Http::get($this->apiUrl, [
            'exchange' => $exchange,
            'token' => $this->apiToken,
        ]);

        if (!$response->successful()) {
            return [];
        }

        return $response->json()['data'] ?? [];
    }
}
