<?php
// app/Repositories/CompanyEarningsRepository.php
namespace App\Repositories;

use App\Repositories\Interfaces\CompanyEarningsRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class CompanyEarningsRepository implements CompanyEarningsRepositoryInterface
{
    public function __construct(
        private readonly string $base = 'https://www.alphavantage.co/query'
    ) {}

    public function fetchFromApi(string $symbol): array
    {
        $symbol = strtoupper($symbol);
        return Cache::remember("earnings:$symbol", now()->addMinutes(15), function () use ($symbol) {
            $resp = Http::timeout(20)->acceptJson()->get($this->base, [
                'function' => 'EARNINGS',
                'symbol'   => $symbol,
                'apikey'   => config('services.alphavantage.key'),
            ]);
            $data = $resp->json() ?? [];
            // jika rate limit / error, tetap kembalikan struktur aman
            if (!$resp->ok() || isset($data['Note']) || isset($data['Information']) || isset($data['Error Message'])) {
                return ['symbol' => $symbol, 'annualEarnings' => [], 'quarterlyEarnings' => []];
            }
            return $data;
        });
    }
}
