<?php

// namespace App\Services;

// use App\Repositories\Interfaces\CompanyDividendApiRepositoryInterface;
// use App\Services\Interfaces\CompanyDividendApiServiceInterface;
// use Illuminate\Support\Facades\Cache;
// use Illuminate\Support\Facades\Log;

// class  CompanyDividendApiService implements CompanyDividendApiServiceInterface
// {
//     protected $CompanyDividendRepo;

//     public function __construct(CompanyDividendApiRepositoryInterface $CompanyDividendRepo)
//     {
//         $this->CompanyDividendRepo = $CompanyDividendRepo;
//     }

//     public function fetchDividends(array $params): array
//     {
//         $cacheKey = 'CompanyDividend_dividends_' . $params['symbol'];

//         return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($params, $cacheKey) {
//             $raw = $this->CompanyDividendRepo->getDividends($params);

//             // Pastikan ada data, jika tidak beri array kosong
//             $dividends = $raw['data'] ?? $raw ?? [];

//             $data = collect($dividends)->map(function ($item) {
//                 return [
//                     'ex_dividend_date' => $item['ex_dividend_date'] ?? null,
//                     'declaration_date' => $item['declaration_date'] ?? null,
//                     'record_date'      => $item['record_date'] ?? null,
//                     'payment_date'     => $item['payment_date'] ?? null,
//                     'amount'           => $item['amount'] ?? null,
//                 ];
//             })->values()->toArray();

//             return [
//                 'status' => true,
//                 'data'   => $data,
//             ];
//         });
//     }
// }



namespace App\Services;

use App\Repositories\Interfaces\CompanyDividendApiRepositoryInterface;
use App\Services\Interfaces\CompanyDividendApiServiceInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CompanyDividendApiService implements CompanyDividendApiServiceInterface
{
    protected CompanyDividendApiRepositoryInterface $dividendRepo;
    protected int $cacheTtl;

    public function __construct(CompanyDividendApiRepositoryInterface $dividendRepo)
    {
        $this->dividendRepo = $dividendRepo;
        $this->cacheTtl = (int) env('ALPHAVANTAGE_CACHE_TTL', 600); // default 10 menit
    }

    public function fetchDividends(array $params): array
    {
        $symbol = strtoupper($params['symbol'] ?? 'UNKNOWN');
        $fromYear = $params['from_year'] ?? null;
        $cacheKey = "CompanyDividend_dividends_{$symbol}_{$fromYear}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($params, $cacheKey) {
            Log::info("Fetching dividends from repository for cacheKey: {$cacheKey}");

            $raw = $this->dividendRepo->getDividends($params);

            if (!isset($raw['data']) || !is_array($raw['data'])) {
                Log::warning("No dividend data found from repository", ['raw' => $raw]);
                $raw['data'] = [];
            }

            $data = collect($raw['data'])->map(function ($item) {
                return [
                    'ex_dividend_date' => $item['ex_dividend_date'] ?? null,
                    'declaration_date' => $item['declaration_date'] ?? null,
                    'record_date'      => $item['record_date'] ?? null,
                    'payment_date'     => $item['payment_date'] ?? null,
                    'amount'           => isset($item['amount']) ? (float)$item['amount'] : null,
                ];
            })->values()->toArray();

            return [
                'status' => $raw['status'] ?? true,
                'code'   => $raw['code'] ?? 200,
                'message'=> $raw['message'] ?? 'OK',
                'data'   => $data,
                'meta'   => $raw['meta'] ?? null,
            ];
        });
    }
}
