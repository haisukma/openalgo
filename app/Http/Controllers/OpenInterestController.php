<?php

namespace App\Http\Controllers;

use App\Services\OpenInterestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;

class OpenInterestController extends Controller
{
    protected $service;

    public function __construct(OpenInterestService $service)
    {
        $this->service = $service;
    }

    /**
     * Tampilkan data Open Interest untuk simbol saham tertentu.
     */
    public function show(string $symbol)
    {
        try {
            // Ambil data dari service
            $data = $this->service->getOpenInterestData($symbol);

            // Jika gagal ambil data
            if (isset($data['error'])) {
                Log::warning("Open Interest data not found for {$symbol}");

                return view('alphavantage.company_openinterest.show', [
                    'symbol' => strtoupper($symbol),
                    'source' => $data['source'] ?? 'unknown',
                    'expiration' => $data['expiration'] ?? null,
                    'option_open_interest_stats' => $data['option_open_interest_stats'] ?? [],
                    'highest_open_interest_options' => $data['highest_open_interest_options'] ?? [],
                    'option_oi_total_by_expiry' => $data['option_oi_total_by_expiry'] ?? [],
                    'open_interest_by_strike' => $data['open_interest_by_strike'] ?? [],
                    'activeTab' => 'option_openinterest',
                    'error' => $data['error'],
                ]);
            }

            // Tambahkan indikator tab aktif ke data hasil service
            $data['activeTab'] = 'option_openinterest';

            // Render view utama
            return view('alphavantage.company_openinterest.show', $data);

        } catch (\Throwable $e) {
            Log::error("Error loading Open Interest for {$symbol}: " . $e->getMessage());

            return view('alphavantage.company_openinterest.show', [
                'symbol' => strtoupper($symbol),
                'source' => 'error',
                'activeTab' => 'option_openinterest',
                'error' => 'Terjadi kesalahan saat memuat data Open Interest.',
                'option_open_interest_stats' => [],
                'highest_open_interest_options' => [],
                'option_oi_total_by_expiry' => [],
                'open_interest_by_strike' => [],
            ]);
        }
    }
}
