<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class FredService
{
    protected $baseUrl = 'https://api.stlouisfed.org/fred';
    protected $apiKey;

    public function __construct()
    {
        $this->apiKey = config('services.fred.key');
    }

    public function getSeriesObservations($seriesId, $params = [])
    {
        $query = array_merge([
            'series_id' => $seriesId,
            'api_key'   => $this->apiKey,
            'file_type' => 'json'
        ], $params);

        $response = Http::get($this->baseUrl . '/series/observations', $query);

        if ($response->successful()) {
            return $response->json();
        }

        return null;
    }
}
