<?php

namespace App\Http\Controllers;

use App\Http\Requests\Alpha\CompanyOverviewSearchRequest;
use App\Services\Interfaces\CompanyOverviewServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;

class CompanyOverviewController extends Controller
{
    public function __construct(private CompanyOverviewServiceInterface $svc) {}

    /**
     * Endpoint web untuk autosuggest di navbar.
     * GET /companyoverview/search/tickers?q=...&limit=10
     */
    public function search(CompanyOverviewSearchRequest $request): JsonResponse
    {
        ['q' => $q, 'limit' => $limit] = $request->sanitized();

        if ($q === '') {
            return response()->json(['data' => [], 'count' => 0]);
        }

        $rows = $this->svc->suggest($q, $limit);

        $data = $rows->map(fn($r) => [
            'symbol'     => $r->symbol,
            'name'       => $r->name,
            'exchange'   => $r->exchange,
            'market_cap' => (float) $r->market_capitalization,
            'url'        => route('companyoverview.show', $r->symbol),
        ])->values();

        return response()->json([
            'data'  => $data,
            'count' => $data->count(),
        ]);
    }

    /**
     * Halaman detail web
     * GET /companyoverview/{symbol}
     */
    public function show(string $symbol)
    {
        $symbol = strtoupper(trim($symbol));

        try {
            $company = $this->svc->getBySymbol($symbol);
        } catch (ModelNotFoundException $e) {
            $company = null;
        } catch (\Throwable $e) {
            Log::warning('CompanyOverview show failed', [
                'symbol' => $symbol,
                'msg' => $e->getMessage(),
            ]);
            $company = null;
        }

        $activeTab = request('tab', 'advance-tool-overview');
        return view('alphavantage.company_overview.show', compact('company', 'symbol', 'activeTab'));
    }

    // =========================================================
    // 🧮 Tambahan: Endpoint Open Interest
    // =========================================================
    /**
     * Ambil data open interest untuk symbol tertentu.
     * GET /companyoverview/{symbol}/open-interest
     */
    public function openInterest(string $symbol): JsonResponse
    {
        $symbol = strtoupper(trim($symbol));

        try {
            $data = $this->svc->getOpenInterestData($symbol);
            return response()->json([
                'symbol' => $symbol,
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            Log::error("Gagal ambil open interest untuk {$symbol}: " . $e->getMessage());
            return response()->json([
                'error' => "Gagal mengambil data open interest untuk {$symbol}",
            ], 500);
        }
    }

        // =========================================================
    // 📊 Tambahan: Endpoint Option Volume
    // =========================================================
    /**
     * Ambil data option volume untuk symbol tertentu.
     * GET /companyoverview/{symbol}/option-volume
     */
    public function optionVolume(string $symbol): JsonResponse
    {
        $symbol = strtoupper(trim($symbol));

        try {
            $data = $this->svc->getOptionVolumeData($symbol);
            return response()->json([
                'symbol' => $symbol,
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            Log::error("Gagal ambil option volume untuk {$symbol}: " . $e->getMessage());
            return response()->json([
                'error' => "Gagal mengambil data option volume untuk {$symbol}",
            ], 500);
        }
    }

}
