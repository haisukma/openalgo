<?php

namespace App\Repositories;

use App\Repositories\Interfaces\PennyScreenerRepositoryInterface;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use Exception;

class PennyScreenerRepository implements PennyScreenerRepositoryInterface
{
    private string $baseUrl;
    private string $apiKey;

    public function __construct()
{
    $this->baseUrl = config('services.alphavantage.base');
    $this->apiKey = config('services.alphavantage.key');
    
    // Debug
    \Log::info('Alpha Vantage Config', [
        'base' => $this->baseUrl,
        'key' => $this->apiKey ? substr($this->apiKey, 0, 6) . '...' : 'NOT SET'
    ]);
    
    if (empty($this->apiKey)) {
        throw new \RuntimeException(
            'Alpha Vantage API Key is not configured. ' .
            'Please check your .env file for ALPHAVANTAGE_API_KEY'
        );
    }
}
    // =========================
    // 🔹 Listing and Filter
    // =========================
    public function getAllListedTickers(): array
    {
        $url = "{$this->baseUrl}?function=LISTING_STATUS&apikey={$this->apiKey}";
        $response = Http::timeout(30)->get($url);
        if (!$response->ok()) return [];

        $rows = array_filter(array_map('str_getcsv', explode("\n", trim($response->body()))));
        $headers = array_shift($rows);
        $tickers = [];

        foreach ($rows as $row) {
            if (count($row) !== count($headers)) continue;
            $data = array_combine($headers, $row);
            if (!$data || !isset($data['symbol'])) continue;

            if (
                ($data['status'] ?? '') === 'Active' &&
                strtolower($data['assetType'] ?? '') === 'stock' &&
                !$this->isInvalidStock($data)
            ) {
                $tickers[] = [
                    'symbol' => $data['symbol'],
                    'name'   => $data['name'] ?? '',
                ];
            }
        }

        return array_slice($tickers, 0, 4000);
    }

    private function isInvalidStock(array $row): bool
    {
        $symbol = $row['symbol'];
        $name = strtolower($row['name']);
        $invalidSymbols = ['-WS', '-W', '-WT', '-U', '-UN', '-RT'];
        $invalidNames = ['warrant', 'unit', 'right', 'spac', 'acquisition', 'capital', 'holdings', 'corp', 'etf'];

        foreach ($invalidSymbols as $x) if (str_contains($symbol, $x)) return true;
        foreach ($invalidNames as $x) if (str_contains($name, $x)) return true;

        return false;
    }

    // =========================
    // 🔹 Core Data Functions
    // =========================
    public function getPriceData(string $symbol): array
    {
        $url = "{$this->baseUrl}?function=TIME_SERIES_DAILY_ADJUSTED&symbol={$symbol}&apikey={$this->apiKey}";
        $res = Http::timeout(30)->get($url)->json();

        if (!isset($res['Time Series (Daily)'])) {
            return ['price' => 0, 'price_change_str' => '', 'dollar_volume' => 0, 'one_month_change' => 0];
        }

        $ts = $res['Time Series (Daily)'];
        $dates = array_keys($ts);
        rsort($dates);

        if (count($dates) < 2) return ['price' => 0, 'price_change_str' => '', 'dollar_volume' => 0, 'one_month_change' => 0];

        $lastDate = $dates[0];
        $prevDate = $dates[1];

        $lastClose = (float)$ts[$lastDate]['4. close'];
        $prevClose = (float)$ts[$prevDate]['4. close'];
        $volume = (float)$ts[$lastDate]['6. volume'];

        $priceChangeAbs = $lastClose - $prevClose;
        $priceChange = $prevClose != 0 ? ($priceChangeAbs / $prevClose) * 100 : 0;
        $arrow = $priceChangeAbs > 0 ? '▲' : '▼';
        $priceChangeStr = "{$arrow}$" . number_format(abs($priceChangeAbs), 2) . " (" . number_format($priceChange, 2) . "%)";
        $dollarVolume = $lastClose * $volume;

        // 1 month change
        $lastDatetime = Carbon::parse($lastDate);
        $oneMonthAgo = $lastDatetime->subDays(22);
        $oneMonthDate = null;
        foreach ($dates as $d) {
            if (Carbon::parse($d)->lte($oneMonthAgo)) {
                $oneMonthDate = $d;
                break;
            }
        }

        $oneMonthChange = 0;
        if ($oneMonthDate) {
            $priceMonthAgo = (float)$ts[$oneMonthDate]['4. close'];
            if ($priceMonthAgo > 0) {
                $oneMonthChange = (($lastClose - $priceMonthAgo) / $priceMonthAgo) * 100;
            }
        }

        return [
            'price' => $lastClose,
            'price_change_str' => $priceChangeStr,
            'dollar_volume' => $dollarVolume,
            'one_month_change' => $oneMonthChange
        ];
    }

    public function getOverview(string $symbol): array
    {
        $url = "{$this->baseUrl}?function=OVERVIEW&symbol={$symbol}&apikey={$this->apiKey}";
        try {
            $data = Http::timeout(30)->get($url)->json();
        } catch (Exception) {
            $data = [];
        }

        $priceData = $this->getPriceData($symbol);
        $price = $priceData['price'];
        $marketCap = (float)($data['MarketCapitalization'] ?? 0);
        $target = (float)($data['AnalystTargetPrice'] ?? 0);

        // target price
        $targetPrice = "No Data";
        if ($target > 0 && $price > 0) {
            $diffPct = (($target - $price) / $price) * 100;
            $arrow = $diffPct > 0 ? "upside" : "downside";
            $targetPrice = "$" . number_format($target, 2) . " (" . number_format(abs($diffPct), 1) . "% {$arrow})";
        }

        // analyst consensus (mengikuti logika Python)
        try {
            $sb = (int)($data['AnalystRatingStrongBuy'] ?? 0);
            $b  = (int)($data['AnalystRatingBuy'] ?? 0);
            $h  = (int)($data['AnalystRatingHold'] ?? 0);
            $s  = (int)($data['AnalystRatingSell'] ?? 0);
            $ss = (int)($data['AnalystRatingStrongSell'] ?? 0);
            $total = $sb + $b + $h + $s + $ss;
            $score = ($sb * 2 + $b * 1 - $s * 1 - $ss * 2);
            $ratio = $total > 0 ? $score / $total : 0;

            if ($ratio >= 1.2) $consensus = "Strong Buy";
            elseif ($ratio >= 0.4) $consensus = "Moderate Buy";
            elseif ($ratio >= -0.3) $consensus = "Hold";
            elseif ($ratio >= -1.2) $consensus = "Moderate Sell";
            else $consensus = "Strong Sell";
        } catch (Exception) {
            $consensus = "No Data";
        }

        return [
            'market_cap' => $marketCap,
            'analyst_consensus' => $consensus,
            'target_price' => $targetPrice,
            'name' => $data['Name'] ?? $symbol,
            ...$priceData
        ];
    }

    // =========================
    // 🔹 Screening Logic
    // =========================
    public function findPennyStocks(): array
    {
        $tickers = $this->getAllListedTickers();
        $batchSize = 150;
        $results = [];

        foreach (array_chunk($tickers, $batchSize) as $i => $batch) {
            logger("Processing batch " . ($i + 1) . " (" . count($batch) . " stocks)...");
            foreach ($batch as $t) {
                $overview = $this->getOverview($t['symbol']);
                $price = $overview['price'] ?? 0;
                $marketCap = $overview['market_cap'] ?? 0;

                if ($price <= 0 || $marketCap <= 0) continue;
                if ($price < 5 && $marketCap < 300_000_000) {
                    $results[] = [
                        "Symbol" => $t['symbol'],
                        "Name" => $overview['name'],
                        "Price" => $overview['price'],
                        "Analyst Consensus" => $overview['analyst_consensus'],
                        "Target Price" => $overview['target_price'],
                        "Price Change" => $overview['price_change_str'],
                        "Market Cap" => $this->formatNumber($marketCap),
                        "Dollar Volume" => $this->formatNumber($overview['dollar_volume']),
                        "1 Month %" => number_format($overview['one_month_change'], 2) . "%",
                    ];
                }
            }

            // Respect Alpha Vantage rate limit (5 requests/minute)
            sleep(60);
        }

        return $results;
    }

    // =========================
// 🔹 Tambahan dari Interface
// =========================
public function fetchStockDetails(array $t): ?array
{
    $overview = $this->getOverview($t['symbol']);

    $price = $overview['price'] ?? 0;
    $marketCap = $overview['market_cap'] ?? 0;

    if ($price <= 0 || $marketCap <= 0) return null;

    // Penny stock filter
    if ($price < 5 && $marketCap < 300_000_000) {
        return [
            "Symbol" => $t['symbol'],
            "Name" => $overview['name'],
            "Price" => $overview['price'],
            "Analyst Consensus" => $overview['analyst_consensus'],
            "Target Price" => $overview['target_price'],
            "Price Change" => $overview['price_change_str'],
            "Market Cap" => $this->formatNumber($marketCap),
            "Dollar Volume" => $this->formatNumber($overview['dollar_volume']),
            "1 Month %" => number_format($overview['one_month_change'], 2) . "%",
            "Article" => $this->getLatestArticle($t['symbol']),
        ];
    }

    return null;
}

public function getLatestArticle(string $symbol): ?string
{
    $url = "{$this->baseUrl}?function=NEWS_SENTIMENT&tickers={$symbol}&apikey={$this->apiKey}";
    $r = Http::timeout(30)->get($url)->json();

    if (!isset($r['feed'][0])) return "No Article";

    try {
        $a = $r['feed'][0];
        $date = Carbon::createFromFormat('Ymd\THis', $a['time_published'])->format('M d, Y');
        return "{$date} - {$a['title']}";
    } catch (Exception) {
        return "No Article";
    }
}

    // =========================
    // 🔹 Helper
    // =========================
    private function formatNumber($value): string
    {
        if ($value >= 1e9) return "$" . number_format($value / 1e9, 2) . "B";
        if ($value >= 1e6) return "$" . number_format($value / 1e6, 2) . "M";
        if ($value >= 1e3) return "$" . number_format($value / 1e3, 2) . "K";
        return "$" . number_format($value, 0);
    }
}
