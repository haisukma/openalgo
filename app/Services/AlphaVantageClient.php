<?php
// app/Services/AlphaVantageClient.php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;


class AlphaVantageClient
{
    private function base(): string
    {
        return config('services.alphavantage.base', 'https://www.alphavantage.co/query');
    }

    private function apiKey(): string
    {
        $key = config('services.alphavantage.key')
            ?? env('ALPHAVANTAGE_API_KEY')
            ?? env('ALPHAVANTAGE_KEY');

        if (!$key) {
            throw new \RuntimeException('Alpha Vantage API key missing (services.alphavantage.key)');
        }
        return $key;
    }

    private function isListingCsv(string $head): bool
    {
        $h = ltrim($head, "\xEF\xBB\xBF \t\r\n");
        return str_starts_with($h, 'symbol,name,exchange');
    }

    /** Path target tetap (tanpa tanggal) */
    private function listingTargetPath(string $state): string
    {
        $relative = $state === 'delisted'
            ? 'alphavantage/listing/listing_delisted.csv'
            : 'alphavantage/listing/listing_active.csv';

        // return Storage::disk('local')->path($relative);

        // GANTI: sebelumnya Storage::disk('local')->path($relative)
        return storage_path('app/' . ltrim($relative, '/'));
    }

    /**
     * Unduh LISTING_STATUS (active|delisted) dan OVERWRITE 1 file tetap.
     * - Param $date tetap didukung (untuk snapshot historis), tapi file yang dipakai tetap sama.
     * - Atomic replace (.tmp → rename) agar pembaca tidak kena partial write.
     */
    public function downloadListingStatus(string $state = 'active', ?string $date = null): string
    {
        if ($date && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new \InvalidArgumentException("Invalid date format: {$date}, expected YYYY-MM-DD");
        }

        $query = [
            'function' => 'LISTING_STATUS',
            'apikey'   => $this->apiKey(),
        ];
        if ($state === 'delisted') $query['state'] = 'delisted';
        if ($date) $query['date'] = $date;

        $resp = Http::withHeaders(['User-Agent' => 'openalgo/1.0'])
            ->timeout(90)
            ->retry(3, 800)
            ->get($this->base(), $query);

        $resp->throw();

        $body = $resp->body();
        $head = substr($body, 0, 200);

        // Validasi CSV
        if (
            ! $this->isListingCsv($head) ||
            str_contains($head, 'Thank you for using Alpha Vantage') ||
            str_starts_with(ltrim($head), '{')
        ) {
            // Simpan 1 error file tetap (tidak numpuk)
            // $errPath = Storage::disk('local')->path('alphavantage/listing/listing_error.txt');

            $errPath = storage_path('app/alphavantage/listing/listing_error.txt');

            @mkdir(dirname($errPath), 0775, true);
            file_put_contents($errPath, $body);
            throw new \RuntimeException("Alpha Vantage returned non-CSV (see: {$errPath})");
        }

        // Target tetap + atomic replace
        $target = $this->listingTargetPath($state);
        @mkdir(dirname($target), 0775, true);
        $tmp = $target . '.tmp';

        // Tulis ke .tmp lalu replace
        $out = fopen($tmp, 'wb');
        if ($out === false) {
            throw new \RuntimeException("Cannot open temp file for writing: {$tmp}");
        }
        fwrite($out, $body);
        fclose($out);

        if (!@rename($tmp, $target)) {
            // fallback copy jika beda device
            if (!@copy($tmp, $target)) {
                @unlink($tmp);
                throw new \RuntimeException("Failed to replace target file: {$target}");
            }
            @unlink($tmp);
        }

        return $target;
    }


    /* =======================
     * Tambahan: helper JSON + cache
     * ======================= */
    private function getJson(array $params, ?int $ttl = null): array
    {
        // gunakan TTL dari services.alphavantage.cache_ttl (default 60)
        $ttl = $ttl ?? (int) config('services.alphavantage.cache_ttl', 60);
        $params['apikey'] = $this->apiKey();

        ksort($params);
        $cacheKey = 'av:' . md5(json_encode($params, JSON_UNESCAPED_SLASHES));

        return Cache::remember($cacheKey, $ttl, function () use ($params) {
            $res = Http::withHeaders(['User-Agent' => 'openalgo/1.0'])
                ->timeout(25)
                ->acceptJson()
                ->get($this->base(), $params);

            if (!$res->ok())           return ['ok' => false, 'error' => 'HTTP ' . $res->status()];
            $data = $res->json();
            if (!is_array($data))      return ['ok' => false, 'error' => 'Unexpected response (non-JSON)'];
            if (isset($data['Note']) || isset($data['Error Message'])) {
                return ['ok' => false, 'error' => ($data['Note'] ?? $data['Error Message'])];
            }
            return ['ok' => true, 'data' => $data];
        });
    }




    /* =======================
     * Tambahan: INDICATORS
     * ======================= */

    public function vwap(string $symbol, string $interval = '15min'): array
    {
        $r = $this->getJson([
            'function' => 'VWAP',
            'symbol'   => strtoupper($symbol),
            'interval' => $interval,
        ]);
        if (!$r['ok']) return $r;

        $series = $r['data']['Technical Analysis: VWAP'] ?? null;
        if (!is_array($series) || !$series) {
            return ['ok' => false, 'error' => 'VWAP series missing'];
        }

        $ts = array_key_first($series);
        return [
            'ok'     => true,
            'latest' => ['timestamp' => $ts, 'vwap' => $series[$ts]['VWAP'] ?? null],
            'series' => $series,
        ];
    }

    public function macd(string $symbol, string $interval = 'daily', string $seriesType = 'open'): array
    {
        $r = $this->getJson([
            'function'    => 'MACD',
            'symbol'      => strtoupper($symbol),
            'interval'    => $interval,
            'series_type' => $seriesType,
        ]);
        if (!$r['ok']) return $r;

        $series = $r['data']['Technical Analysis: MACD'] ?? null;
        if (!is_array($series) || !$series) {
            return ['ok' => false, 'error' => 'MACD series missing'];
        }

        $ts = array_key_first($series);
        $pt = $series[$ts] ?? [];
        return [
            'ok'     => true,
            'latest' => [
                'timestamp'   => $ts,
                'macd'        => $pt['MACD'] ?? null,
                'macd_signal' => $pt['MACD_Signal'] ?? null,
                'macd_hist'   => $pt['MACD_Hist'] ?? null,
            ],
            'series' => $series,
        ];
    }

    public function rsi(string $symbol, string $interval = 'weekly', int $period = 10, string $seriesType = 'open'): array
    {
        $r = $this->getJson([
            'function'    => 'RSI',
            'symbol'      => strtoupper($symbol),
            'interval'    => $interval,
            'time_period' => $period,
            'series_type' => $seriesType,
        ]);
        if (!$r['ok']) return $r;

        $series = $r['data']['Technical Analysis: RSI'] ?? null;
        if (!is_array($series) || !$series) {
            return ['ok' => false, 'error' => 'RSI series missing'];
        }

        $ts = array_key_first($series);
        return [
            'ok'     => true,
            'latest' => ['timestamp' => $ts, 'rsi' => $series[$ts]['RSI'] ?? null],
            'series' => $series,
        ];
    }

    public function bbands(
        string $symbol,
        string $interval = 'weekly',
        int $period = 5,
        string $seriesType = 'close',
        int $nbup = 3,
        int $nbdn = 3
    ): array {
        $r = $this->getJson([
            'function'   => 'BBANDS',
            'symbol'     => strtoupper($symbol),
            'interval'   => $interval,
            'time_period' => $period,
            'series_type' => $seriesType,
            'nbdevup'    => $nbup,
            'nbdevdn'    => $nbdn,
        ]);
        if (!$r['ok']) return $r;

        $series = $r['data']['Technical Analysis: BBANDS'] ?? null;
        if (!is_array($series) || !$series) {
            return ['ok' => false, 'error' => 'BBANDS series missing'];
        }

        $ts = array_key_first($series);
        $pt = $series[$ts] ?? [];
        return [
            'ok'     => true,
            'latest' => [
                'timestamp' => $ts,
                'upper'     => $pt['Real Upper Band']  ?? null,
                'middle'    => $pt['Real Middle Band'] ?? null,
                'lower'     => $pt['Real Lower Band']  ?? null,
            ],
            'series' => $series,
        ];
    }

    // ... (fetchDailyAdjusted, fetchOverview tetap)



    public function fetchFunction(string $function, string $symbol, array $extra = [], ?int $ttl = null): array
    {
        $params = array_merge([
            'function' => $function,
            'symbol'   => strtoupper($symbol),
        ], $extra);

        return $this->getJson($params, $ttl);
    }



    /**
     * NEWS_SENTIMENT
     * @param string $tickers   e.g. "AAPL" atau "AAPL,MSFT"
     * @param int    $limit     10 | 20 | 30 | 50
     * @param string $sort      LATEST | EARLIEST
     * @param string|null $topics  e.g. "Technology,Financial Markets"
     * @param int|null $ttl     override TTL cache (detik); default pakai config
     * @return array            ['ok'=>bool,'data'=>array] atau ['ok'=>false,'error'=>string]
     */
    public function newsSentiment(
        string $tickers,
        int $limit = 50,
        string $sort = 'LATEST',
        ?string $topics = null,
        ?int $ttl = null
    ): array {
        $params = [
            'function' => 'NEWS_SENTIMENT',
            'tickers'  => strtoupper($tickers),
            'limit'    => $limit,
            'sort'     => strtoupper($sort),
        ];
        if ($topics) {
            $params['topics'] = $topics;
        }
        return $this->getJson($params, $ttl);
    }
}
