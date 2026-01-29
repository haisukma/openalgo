<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\CompanyOverviewApiResource;
use App\Http\Resources\Collections\BaseResourceCollection;
use App\Services\Interfaces\CompanyOverviewServiceInterface;

class CompanyOverviewApiController extends Controller
{
    public function __construct(
        private readonly CompanyOverviewServiceInterface $service
    ) {}

    public function show(Request $request)
    {
        try {
            $symbol = strtoupper($request->query('symbol', 'IBM'));

            // Validasi format symbol
            if (!preg_match('/^[A-Z.\-]{1,10}$/', $symbol)) {
                return response()->json([
                    'status'  => false,
                    'code'    => 422,
                    'message' => 'Invalid symbol format',
                    'data'    => null,
                ], 422);
            }

            // Ambil data overview dari service
            $data = $this->service->getOverview($symbol);

            // Jika kosong / kemungkinan rate limited
            if (empty($data) || empty($data['Symbol'] ?? null)) {
                return response()->json([
                    'status'  => false,
                    'code'    => 429,
                    'message' => 'No data (possibly rate-limited). Try again later.',
                    'data'    => $data, // kirim raw untuk bantu debug ringan
                ], 429);
            }

            // Bungkus ke collection agar konsisten
            return new BaseResourceCollection(
                collect([$data]), // koleksi 1 item
                CompanyOverviewApiResource::class
            );
        } catch (\Throwable $e) {
            // Opsional: log error
            // report($e); // atau Log::error($e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'status'  => false,
                'code'    => 500,
                'message' => 'Server Error: ' . $e->getMessage(),
                'data'    => null,
            ], 500);
        }
    }
}
