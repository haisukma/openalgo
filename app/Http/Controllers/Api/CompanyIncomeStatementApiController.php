<?php
// app/Http/Controllers/Api/CompanyIncomeStatementApiController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Interfaces\CompanyFinancialsServiceInterface;
use App\Http\Resources\CompanyIncomeStatementApiResource;
use App\Http\Resources\Collections\BaseResourceCollection;
use App\Http\Resources\CompanyIncomeStatementResponseResource;

class CompanyIncomeStatementApiController extends Controller
{
    public function __construct(
        private readonly CompanyFinancialsServiceInterface $service
    ) {}

    /**
     * GET /api/company-income-statement?symbol=IBM&period=annual|quarterly&limit=12
     */
    public function index(Request $request)
    {
        try {
            $symbol = strtoupper($request->query('symbol', 'IBM'));
            $period = $request->query('period', 'annual');   // annual|quarterly
            $limit  = (int) $request->query('limit', 12);    // 1..40

            // Validasi simbol
            if (!preg_match('/^[A-Z.\-]{1,10}$/', $symbol)) {
                return response()->json([
                    'status'  => false,
                    'code'    => 422,
                    'message' => 'Invalid symbol format',
                    'data'    => null,
                ], 422);
            }

            // Normalisasi period & limit
            if (!in_array($period, ['annual', 'quarterly'], true)) {
                $period = 'annual';
            }
            $limit = max(1, min($limit, 40));

            // Ambil & normalisasi data dari service
            $rows = $this->service->getCompanyIncomeStatement($symbol, $period, $limit);
            $collection = collect($rows);

            if ($collection->isEmpty()) {
                return response()->json([
                    'status'  => false,
                    'code'    => 429,
                    'message' => 'No data (possibly rate-limited). Try again later.',
                    'data'    => null,
                ], 429);
            }

            // KEMBALIKAN PAKAI BaseResourceCollection (seperti dividends)
            return (new CompanyIncomeStatementResponseResource($collection))
                ->additional([
                    'status'  => true,
                    'code'    => 200,
                    'message' => 'OK',
                    'meta'    => [
                        'symbol' => $symbol,
                        'period' => $period,
                        'limit'  => $limit,
                    ],
                ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'code'    => 500,
                'message' => 'Server Error: ' . $e->getMessage(),
                'data'    => null,
            ], 500);
        }
    }
}
