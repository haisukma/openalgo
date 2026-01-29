<?php

namespace App\Services;

use App\Services\Interfaces\OptionServiceInterface;
use App\Repositories\Interfaces\OptionRepositoryInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class OptionService implements OptionServiceInterface
{
    protected $repo;

    public function __construct(OptionRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function getOptionData(string $symbol): array
    {
        try {
            $apiKey = config('services.alphavantage.key');
            $apiUrl = config('services.alphavantage.base') . "?function=HISTORICAL_OPTIONS&symbol={$symbol}&apikey={$apiKey}";

            Log::info("🔍 Fetching from AlphaVantage", ['url' => $apiUrl]);

            $response = Http::timeout(15)->get($apiUrl);

            Log::info("✅ AlphaVantage response", [
                'status' => $response->status(),
                'body' => substr($response->body(), 0, 500)
            ]);

            if ($response->failed()) {
                throw new Exception("AlphaVantage API gagal: " . $response->status());
            }

            $raw = $response->json();

            if (empty($raw['data']) || !is_array($raw['data'])) {
                throw new Exception("AlphaVantage API tidak mengembalikan data valid: " . json_encode($raw));
            }

            // Ambil data utama
            $data = collect($raw['data']);

            // 🔹 Ambil top 20 option dengan volume tertinggi (gabungan call & put)
                $highestVolume = collect($data)
                    ->sortByDesc(function ($item) {
                        return (int)str_replace(',', '', $item['volume'] ?? 0);
                    })
                    ->take(20)
                    ->values()
                    ->map(function ($item) {
                        return [
                            'symbol' => $item['symbol'] ?? null,
                            'expiration' => $item['expiration'] ?? null,
                            'strike' => (float)($item['strike'] ?? 0),
                            'type' => strtolower($item['type'] ?? ''),
                            'volume' => (int)str_replace(',', '', $item['volume'] ?? 0),
                        ];
                    })
                    ->toArray();


            // Kelompokkan per expiration
            $grouped = $data->groupBy('expiration');

            $history = $grouped->map(function ($items, $exp) {
                $callVol = $items->where('type', 'call')->sum(function ($d) {
                    return (int)str_replace(',', '', $d['volume'] ?? 0);
                });
                $putVol = $items->where('type', 'put')->sum(function ($d) {
                    return (int)str_replace(',', '', $d['volume'] ?? 0);
                });
                $callOi = $items->where('type', 'call')->sum(function ($d) {
                    return (int)str_replace(',', '', $d['open_interest'] ?? 0);
                });
                $putOi = $items->where('type', 'put')->sum(function ($d) {
                    return (int)str_replace(',', '', $d['open_interest'] ?? 0);
                });

                return [
                    'expiration' => $exp,
                    'oi_call' => $callOi,
                    'oi_put' => $putOi,
                    'vol_call' => $callVol,
                    'vol_put' => $putVol,
                ];
            })->sortBy('expiration')->values()->toArray();

            // Ambil expiration terdekat
            $nearest = collect($history)->first();

            return [
                'source' => 'api',
                'data' => [
                    'overview' => [
                        'symbol' => strtoupper($symbol),
                        'expiration' => $nearest['expiration'] ?? null,
                        'volume' => [
                            'call' => $nearest['vol_call'] ?? 0,
                            'put' => $nearest['vol_put'] ?? 0,
                            'total' => ($nearest['vol_call'] ?? 0) + ($nearest['vol_put'] ?? 0),
                            'put_call_ratio' => $this->calculateRatio(
                                $nearest['vol_put'] ?? 0,
                                $nearest['vol_call'] ?? 0
                            ),
                        ],
                        'open_interest' => [
                            'call' => $nearest['oi_call'] ?? 0,
                            'put' => $nearest['oi_put'] ?? 0,
                            'total' => ($nearest['oi_call'] ?? 0) + ($nearest['oi_put'] ?? 0),
                            'put_call_ratio' => $this->calculateRatio(
                                $nearest['oi_put'] ?? 0,
                                $nearest['oi_call'] ?? 0
                            ),
                        ],
                    ],
                    'history' => $history,
                    'highest_volume' => $highestVolume,
                ],
            ];

        } catch (\Throwable $e) {
            Log::error("OptionService@getOptionData gagal untuk {$symbol}: " . $e->getMessage());

            return [
                'source' => 'error',
                'data' => [],
            ];
        }
    }

    /**
     * Hitung rasio dengan aman
     */
    private function calculateRatio($put, $call)
    {
        try {
            $call = (float) $call;
            $put = (float) $put;
            if ($call <= 0) {
                return null;
            }
            return round($put / $call, 2);
        } catch (\Throwable $e) {
            Log::warning('⚠️ Gagal hitung ratio', ['put' => $put, 'call' => $call]);
            return null;
        }
    }
}
