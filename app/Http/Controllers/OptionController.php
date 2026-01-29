<?php

namespace App\Http\Controllers;

use App\Services\Interfaces\OptionServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OptionController extends Controller
{
    protected OptionServiceInterface $service;

    public function __construct(OptionServiceInterface $service)
    {
        $this->service = $service;
    }

    /**
     * Tampilkan data option (overview + chart + table)
     */
    public function show(string $symbol)
    {
        try {
            $symbol = strtoupper(trim($symbol));
            $result = $this->service->getOptionData($symbol);

            // Data utama dari service
            $data = $result['data'] ?? [];
            $history = $data['history'] ?? [];
            $highestVolume = $data['highest_volume'] ?? []; // ✅ Tambahkan ini

            return view('alphavantage.company_optionchart.show', [
                'symbol' => $symbol,
                'source' => $result['source'] ?? 'unknown',
                'data' => $data,
                'history' => $history,
                'highestVolume' => $highestVolume, // ✅ dan kirim ke Blade
            ]);

        } catch (\Throwable $e) {
            Log::error("OptionController@show failed for {$symbol}: " . $e->getMessage());

            // Fallback view dengan notifikasi error
            return view('alphavantage.company_optionchart.show', [
                'symbol' => $symbol,
                'source' => 'error',
                'data' => null,
                'history' => [],
                'highestVolume' => [], // ✅ tambahkan juga agar aman di Blade
                'errorMessage' => 'Terjadi kesalahan saat mengambil data option.'
            ]);
        }
    }
}
