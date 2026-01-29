<?php

namespace App\Services;

use App\Repositories\Interfaces\LargeCompanyRepositoryInterface;
use App\Services\Interfaces\LargeCompanyServiceInterface;

class LargeCompanyService implements LargeCompanyServiceInterface
{
    protected LargeCompanyRepositoryInterface $repo;

    protected array $cacheFiles = [
        'price' => 'price_cache.json',
        'earnings' => 'earnings_cache.json',
        'dividend' => 'dividend_cache.json',
        'employees' => 'employees_cache.json',
        'fx' => 'currency_exchange_cache.json',
        'market' => 'market_cache.json',
    ];

    public function __construct(LargeCompanyRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    /**
     * Format angka besar → K, M, B, T, Z
     */
    private function formatNumber(float|string|null $value): ?string
{
    if ($value === null || $value === '') {
        return null;
    }

    // Jika string numerik → ubah ke float
    if (is_string($value)) {
        // kalau string tidak numerik, langsung return null
        if (!is_numeric($value)) {
            return null;
        }
        $value = (float)$value;
    }

    $abs = abs($value);

    if ($abs >= 1_000_000_000_000_000) {
        return number_format($value / 1_000_000_000_000_000, 2) . 'Z';
    } elseif ($abs >= 1_000_000_000_000) {
        return number_format($value / 1_000_000_000_000, 2) . 'T';
    } elseif ($abs >= 1_000_000_000) {
        return number_format($value / 1_000_000_000, 2) . 'B';
    } elseif ($abs >= 1_000_000) {
        return number_format($value / 1_000_000, 2) . 'M';
    } elseif ($abs >= 1_000) {
        return number_format($value / 1_000, 2) . 'K';
    }

    return number_format($value, 0);
}

    public function getLargestCompanies(int $limit = 100): array
    {
        $symbols = $this->repo->getTopSymbols($limit);

        $priceCache   = $this->repo->readCache($this->cacheFiles['price']);
        $earningsCache= $this->repo->readCache($this->cacheFiles['earnings']);
        $divCache     = $this->repo->readCache($this->cacheFiles['dividend']);
        $empCache     = $this->repo->readCache($this->cacheFiles['employees']);
        $fxCache      = $this->repo->readCache($this->cacheFiles['fx']);
        $marketCache  = $this->repo->readCache($this->cacheFiles['market']);

        $result = [];

        foreach ($symbols as $sym) {
            $symKey = strtoupper($sym);

            $p     = $priceCache[$symKey]   ?? null;
            $m     = $marketCache[$symKey]  ?? null;
            $d     = $divCache[$symKey]     ?? null;
            $e     = $empCache[$symKey]     ?? null;
            $earn  = $earningsCache[$symKey]?? null;

            $overviewDb = $this->repo->getCompanyOverview($symKey);

            // PRICE
            $price = is_array($p) ? ($p['price'] ?? null) : null;
            $currency = is_array($m) ? ($m['currency'] ?? null) : null;

            $priceUsd = null;
            if ($price !== null) {
                if ($currency && isset($fxCache[$currency]['rate'])) {
                    $priceUsd = $price * $fxCache[$currency]['rate'];
                } else {
                    $priceUsd = $price;
                }
            }

            // MARKET CAP
            $marketCap = is_array($m) ? ($m['market_cap'] ?? null) : null;
            if ($marketCap === null && $overviewDb && isset($overviewDb['market_capitalization'])) {
                $marketCap = (float)$overviewDb['market_capitalization'];
            }

            // DIVIDEND
            $divAmount = is_array($d) ? ($d['amount'] ?? null) : null;
            $divAmountUsd = is_array($d) ? ($d['amount_usd'] ?? null) : null;
            $yieldPercent = is_array($d) ? ($d['yield_percent'] ?? null) : null;

            $dividendPerShareDb = $overviewDb['dividend_per_share'] ?? null;

            if ($divAmount === null && $dividendPerShareDb !== null) {
                $divAmount = $dividendPerShareDb;
            }

            if ($yieldPercent === null && $divAmountUsd !== null && $priceUsd) {
                try {
                    $annual = $divAmountUsd * 4;
                    $yieldPercent = ($priceUsd > 0) ? ($annual / $priceUsd) * 100 : null;
                } catch (\Throwable $ex) {
                    $yieldPercent = null;
                }
            }

            // Final row
            $row = [
                'symbol' => $symKey,
                'company' => $overviewDb['name'] ?? null,

                'market_cap' => $marketCap,
                'market_cap_formatted' => $this->formatNumber($marketCap),

                'price' => $price,
                'price_usd' => $priceUsd,

                '1y_change' => $m['1y_change'] ?? null,
                'sector' => $m['sector'] ?? null,

                'employees' => is_array($e) ? ($e['employees'] ?? null) : null,

                'earnings' => [
                    'net_income' => $earn['net_income'] ?? null,
                    'net_income_formatted' => $this->formatNumber($earn['net_income'] ?? null),

                    'revenue' => $earn['revenue'] ?? null,
                    'revenue_formatted' => $this->formatNumber($earn['revenue'] ?? null),
                ],

                'dividend' => [
                    'amount' => $divAmount,
                    'amount_usd' => $divAmountUsd,
                    'yield_percent' => $yieldPercent,
                    'ex_date' => $d['ex_date'] ?? null,
                    'per_share_db' => $dividendPerShareDb,
                ],
            ];

            $result[] = $row;
        }

        usort($result, fn($a, $b) =>
            ($b['market_cap'] ?? -1) <=> ($a['market_cap'] ?? -1)
        );

        return $result;
    }

    public function getCompanyDetail(string $symbol): ?array
    {
        $sym = strtoupper($symbol);

        $merged = $this->getLargestCompanies(2000);
        foreach ($merged as $row) {
            if ($row['symbol'] === $sym) {
                return $row;
            }
        }

        $overview = $this->repo->getCompanyOverview($sym);
        if (!$overview) return null;

        $priceCache = $this->repo->readCache($this->cacheFiles['price']);
        $divCache   = $this->repo->readCache($this->cacheFiles['dividend']);
        $empCache   = $this->repo->readCache($this->cacheFiles['employees']);
        $marketCache= $this->repo->readCache($this->cacheFiles['market']);
        $earnCache  = $this->repo->readCache($this->cacheFiles['earnings']);
        $fxCache    = $this->repo->readCache($this->cacheFiles['fx']);

        $p = $priceCache[$sym] ?? null;
        $m = $marketCache[$sym] ?? null;
        $d = $divCache[$sym] ?? null;
        $e = $empCache[$sym] ?? null;
        $earn = $earnCache[$sym] ?? null;

        $price = is_array($p) ? ($p['price'] ?? null) : null;
        $currency = is_array($m) ? ($m['currency'] ?? null) : null;

        $priceUsd = null;
        if ($price !== null) {
            if ($currency && isset($fxCache[$currency]['rate'])) {
                $priceUsd = $price * $fxCache[$currency]['rate'];
            } else {
                $priceUsd = $price;
            }
        }

        return [
            'symbol' => $sym,
            'company' => $overview['name'] ?? null,
            'overview_db' => $overview,
            'market' => $m,
            'price' => $price,
            'price_usd' => $priceUsd,
            'dividend' => $d,
            'employees' => $e,
            'earnings' => [
                'net_income' => $earn['net_income'] ?? null,
                'net_income_formatted' => $this->formatNumber($earn['net_income'] ?? null),
                'revenue' => $earn['revenue'] ?? null,
                'revenue_formatted' => $this->formatNumber($earn['revenue'] ?? null),
            ],
            'market_cap_formatted' =>
                $this->formatNumber($overview['market_capitalization'] ?? null),
        ];
    }
}
