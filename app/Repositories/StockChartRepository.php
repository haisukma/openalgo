<?php

namespace App\Repositories;

use App\Repositories\Interfaces\StockChartRepositoryInterface;
use GuzzleHttp\Client;

class StockChartRepository implements StockChartRepositoryInterface
{
    private $client;
    private $apiKey;

    public function __construct()
    {
        $this->client = new Client([
            'timeout' => 10, // biar gak lama kalau API gagal
        ]);

        // ⚠️ Hardcoded dulu untuk testing (ganti nanti ke env)
        $this->apiKey = 'F8A2XKW6MPZ3239Z'; // premium key kamu
    }

    public function getStockData(string $symbol, string $interval): array
    {
        try {
            // URL API Alpha Vantage
            $url = "https://www.alphavantage.co/query?function=TIME_SERIES_INTRADAY"
                 . "&symbol={$symbol}"
                 . "&interval={$interval}"
                 . "&apikey={$this->apiKey}";

            $response = $this->client->get($url);
            $data = json_decode($response->getBody()->getContents(), true);

            // Cek apakah respons valid
            $key = "Time Series ($interval)";
            if (!isset($data[$key])) {
                // Kalau limit / error dari API
                if (isset($data['Note']) || isset($data['Error Message'])) {
                    return ['error' => 'Data tidak ditemukan atau API limit tercapai.'];
                }

                // Fallback: coba ambil data harian (daily)
                $fallback = $this->getDailyData($symbol);
                if ($fallback) return $fallback;

                return ['error' => 'Data tidak ditemukan untuk simbol: ' . $symbol];
            }

            // Parsing data intraday
            $dates = [];
            $closePrices = [];

            foreach ($data[$key] as $date => $priceData) {
                $dates[] = $date;
                $closePrices[] = (float)$priceData['4. close'];
            }

            // Balik urutan (biar urut tanggal)
            $dates = array_reverse($dates);
            $closePrices = array_reverse($closePrices);

            return [
                'dates' => $dates,
                'closePrices' => $closePrices,
            ];

        } catch (\Exception $e) {
            return ['error' => 'Gagal memuat data: ' . $e->getMessage()];
        }
    }

    /**
     * Ambil data fallback harian kalau intraday gagal
     */
    private function getDailyData(string $symbol): ?array
    {
        $url = "https://www.alphavantage.co/query?function=TIME_SERIES_DAILY"
             . "&symbol={$symbol}"
             . "&apikey={$this->apiKey}";

        $response = $this->client->get($url);
        $data = json_decode($response->getBody()->getContents(), true);

        if (!isset($data['Time Series (Daily)'])) {
            return null;
        }

        $timeSeries = $data['Time Series (Daily)'];
        $dates = [];
        $closePrices = [];

        foreach ($timeSeries as $date => $priceData) {
            $dates[] = $date;
            $closePrices[] = (float)$priceData['4. close'];
        }

        $dates = array_reverse($dates);
        $closePrices = array_reverse($closePrices);

        return [
            'dates' => $dates,
            'closePrices' => $closePrices,
        ];
    }
}
