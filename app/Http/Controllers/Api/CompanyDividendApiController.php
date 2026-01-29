<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CompanyDividendApiRequest;
use App\Http\Resources\CompanyDividendApiResource;
use App\Http\Resources\Collections\BaseResourceCollection;
use App\Services\Interfaces\CompanyDividendApiServiceInterface;

class CompanyDividendApiController extends Controller
{
    protected CompanyDividendApiServiceInterface $CompanyDividendService;

    public function __construct(CompanyDividendApiServiceInterface $CompanyDividendService)
    {
        $this->CompanyDividendService = $CompanyDividendService;
    }

    public function dividends(CompanyDividendApiRequest $request)
    {
        try {
            // Ambil data validasi dari request
            $params = $request->validated();

            // Normalisasi symbol (default IBM kalau tidak ada)
            $symbol = strtoupper($params['symbol'] ?? 'IBM');

            // Validasi regex untuk symbol
            if (!preg_match('/^[A-Z.\-]{1,10}$/', $symbol)) {
                return response()->json([
                    'status'  => false,
                    'code'    => 422,
                    'message' => 'Invalid symbol format',
                    'data'    => null,
                ], 422);
            }

            // Panggil service dengan symbol
            $result = $this->CompanyDividendService->fetchDividends([
                'symbol' => $symbol
            ]);

            // Ambil data hasil
            $collection = collect($result['data'] ?? []);

            // Kalau kosong (mungkin rate limit / tidak ada data)
            if ($collection->isEmpty()) {
                return response()->json([
                    'status'  => false,
                    'code'    => 429,
                    'message' => 'No data (possibly rate-limited). Try again later.',
                    'data'    => $result ?? null,
                ], 429);
            }

            // Bungkus pakai resource collection
            return new BaseResourceCollection(
                $collection,
                CompanyDividendApiResource::class
            );
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'code'    => 500,
                'message' => 'Server Error: ' . $e->getMessage(),
                'data'    => null
            ], 500);
        }
    }
}
