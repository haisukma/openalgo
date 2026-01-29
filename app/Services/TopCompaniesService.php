<?php

namespace App\Services;

use App\Repositories\Interfaces\TopCompaniesRepositoryInterface;
use App\Services\Interfaces\TopCompaniesServiceInterface;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class TopCompaniesService implements TopCompaniesServiceInterface
{
    protected $repo;
    protected $storagePath;

    public function __construct(TopCompaniesRepositoryInterface $repo)
    {
        $this->repo = $repo;
        $this->storagePath = storage_path('app/public');
    }

    protected function loadJson(string $filename): array
    {
        $path = $this->storagePath . '/' . $filename;
        if (!file_exists($path) || filesize($path) === 0) return [];
        $json = file_get_contents($path);
        return json_decode($json, true) ?: [];
    }

    protected function safeFloat($val): float
    {
        if (is_numeric($val)) return (float)$val;
        return 0.0;
    }

    protected function formatPrice($price)
    {
        if ($price === null) return '-';
        return '$' . number_format($price, 2);
    }

    protected function getAnalystConsensus($row)
    {
        try {
            $sb = (int)($row['analyst_rating_strong_buy'] ?? 0);
            $b  = (int)($row['analyst_rating_buy'] ?? 0);
            $h  = (int)($row['analyst_rating_hold'] ?? 0);
            $s  = (int)($row['analyst_rating_sell'] ?? 0);
            $ss = (int)($row['analyst_rating_strong_sell'] ?? 0);
            $total = $sb + $b + $h + $s + $ss;
            if ($total === 0) return "No Data";
            $score = $sb*2 + $b*1 + $h*0 + $s*-1 + $ss*-2;
            $avg = $score / $total;
            if ($avg >= 1.2) return "Strong Buy";
            elseif ($avg >= 0.4) return "Moderate Buy";
            elseif ($avg >= -0.3) return "Hold";
            elseif ($avg >= -1.2) return "Moderate Sell";
            else return "Strong Sell";
        } catch (\Throwable $e) {
            return "No Data";
        }
    }

    protected function detectCurrency($address)
    {
        if (!$address) return 'USD';
        $mapping = [
            "INDONESIA"=>"IDR","JAPAN"=>"JPY","CHINA"=>"CNY","HONG KONG"=>"HKD","SINGAPORE"=>"SGD",
            "MALAYSIA"=>"MYR","THAILAND"=>"THB","PHILIPPINES"=>"PHP","AUSTRALIA"=>"AUD",
            "NEW ZEALAND"=>"NZD","INDIA"=>"INR","UNITED KINGDOM"=>"GBP","ENGLAND"=>"GBP",
            "FRANCE"=>"EUR","IRELAND"=>"EUR","GERMANY"=>"EUR","NETHERLANDS"=>"EUR","ITALY"=>"EUR",
            "SPAIN"=>"EUR","SWEDEN"=>"SEK","SWITZERLAND"=>"CHF","DENMARK"=>"DKK","CANADA"=>"CAD",
            "BRAZIL"=>"BRL","MEXICO"=>"MXN","SOUTH KOREA"=>"KRW","TAIWAN"=>"TWD",
            "VIETNAM"=>"VND","UNITED STATES"=>"USD"
        ];
        $addr = strtoupper($address);
        foreach ($mapping as $country => $curr) {
            if (str_contains($addr, $country)) return $curr;
        }
        return 'USD';
    }

    protected function getFxRates(array $currencies)
    {
        $fxCache = $this->loadJson('currency_exchange_cache.json');
        $rates = [];
        $today = Carbon::now()->toDateString();
        foreach ($currencies as $curr) {
            $rate = $fxCache[$curr]['rate'] ?? 1.0;
            if (isset($fxCache[$curr]['date']) && $fxCache[$curr]['date'] === $today) {
                $rates[$curr] = $rate;
            } else {
                $rates[$curr] = $rate;
            }
        }
        return $rates;
    }

    public function getTopCompanies(string $type): array
    {
        $companies = $this->repo->getCompanyOverviews()->toArray();

        $prices = $this->loadJson('price_cache.json');
        $earnings = $this->loadJson('earnings_cache.json');
        $employees = $this->loadJson('employees_cache.json');

        $result = [];
        $currencies = array_map(fn($c)=>$this->detectCurrency($c['address'] ?? null), $companies);
        $fxRates = $this->getFxRates(array_unique($currencies));

        foreach ($companies as $row) {
            $symbol = $row['symbol'];
            $currency = $this->detectCurrency($row['address'] ?? null);
            $fx = $fxRates[$currency] ?? 1.0;

            $price = $prices[$symbol]['price'] ?? null;
            $employeeCount = $employees[$symbol] ?? null;
            $earningData = $earnings[$symbol] ?? ['net_income'=>0,'revenue'=>0];
            $dividend = $this->repo->getDividendBySymbol($symbol);
            $dividendYield = $this->repo->getDividendYieldBySymbol($symbol);

            $common = [
                'symbol' => $symbol,
                'name' => $row['name'] ?? '',
                'price' => $this->formatPrice($price),
                'smart_score' => $row['smart_score'] ?? '-',
                'analyst_consensus' => $this->getAnalystConsensus($row),
                'market_cap' => $this->safeFloat($row['market_capitalization']) * $fx,
            ];

            switch($type) {
                case 'marketcap':
                    $result[] = $common;
                    break;
                case 'earnings':
                    $result[] = array_merge($common, [
                        'net_income' => $this->safeFloat($earningData['net_income']) * $fx,
                        'revenue' => $this->safeFloat($earningData['revenue']) * $fx,
                    ]);
                    break;
                case 'revenue':
                    $result[] = array_merge($common, [
                        'net_income' => $this->safeFloat($earningData['net_income']) * $fx,
                        'revenue' => $this->safeFloat($earningData['revenue']) * $fx,
                    ]);
                    break;
                case 'dividend_yield':
                    $result[] = array_merge($common, [
                        'dividend_per_share' => $this->safeFloat($dividend),
                        'dividend_yield' => $this->safeFloat($dividendYield),
                    ]);
                    break;
                case 'employees':
                    $result[] = array_merge($common, [
                        'employees' => $employeeCount ?? '-',
                    ]);
                    break;
            }
        }

        // Sorting
        switch($type){
            case 'marketcap':
                usort($result, fn($a,$b)=>$b['market_cap']<=>$a['market_cap']);
                break;
            case 'earnings':
                usort($result, fn($a,$b)=>$b['net_income']<=>$a['net_income']);
                break;
            case 'revenue':
                usort($result, fn($a,$b)=>$b['revenue']<=>$a['revenue']);
                break;
            case 'dividend_yield':
                usort($result, fn($a,$b)=>$b['dividend_yield']<=>$a['dividend_yield']);
                break;
            case 'employees':
                usort($result, fn($a,$b)=>($b['employees'] ?? 0)<=>($a['employees'] ?? 0));
                break;
        }

        return $result;
    }
}
