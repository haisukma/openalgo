<?php
// app/Repositories/EarningsCalendarRepository.php
namespace App\Repositories;

use App\Repositories\Interfaces\EarningsCalendarRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class EarningsCalendarRepository implements EarningsCalendarRepositoryInterface
{
    public function fetch(string $horizon = '3month', int $ttlSeconds = 300): array
    {
        $horizon = in_array($horizon, ['3month', '6month', '12month']) ? $horizon : '3month';
        $key  = config('services.alphavantage.key');
        abort_if(empty($key), 500, 'Missing ALPHAVANTAGE_API_KEY');

        $url = 'https://www.alphavantage.co/query';
        $params = [
            'function' => 'EARNINGS_CALENDAR',
            'horizon'  => $horizon,
            'datatype' => 'json',
            'apikey'   => $key,
        ];

        $cacheKey = "av:earnings_calendar:{$horizon}:json";

        return Cache::remember($cacheKey, $ttlSeconds, function () use ($url, $params) {
            $resp = Http::timeout(15)
                ->withHeaders(['User-Agent' => 'Laravel/EarningsCalendar 1.0'])
                ->get($url, $params);

            $raw = $this->sanitizeBom((string) $resp->body());

            // Prefer JSON
            $json = json_decode($raw, true);
            if (is_array($json)) {
                if (isset($json['Note']) || isset($json['Information']) || isset($json['Error Message'])) {
                    $msg = $json['Note'] ?? $json['Information'] ?? $json['Error Message'];
                    abort(429, 'AlphaVantage: ' . $msg);
                }
                $items = $json['earningsCalendar'] ?? [];
                if (is_array($items)) {
                    return ['items' => $this->normalize($items), 'source' => 'json'];
                }
            }

            // Fallback CSV
            $items = $this->parseCsvToAssoc($raw);
            return ['items' => $this->normalize($items), 'source' => 'csv'];
        });
    }

    private function normalize(array $rows): array
    {
        return collect($rows)
            // buang baris kalau estimate null atau kosong string
            ->filter(function ($r) {
                $val = $r['estimate'] ?? ($r['Estimate'] ?? null);
                return $val !== null && $val !== '';
            })
            ->map(function ($r) {
                return [
                    'symbol'           => $r['symbol']           ?? ($r['Symbol'] ?? ''),
                    'name'             => $r['name']             ?? ($r['Name'] ?? ''),
                    'reportDate'       => $r['reportDate']       ?? ($r['ReportDate'] ?? ''),       // YYYY-MM-DD
                    'fiscalDateEnding' => $r['fiscalDateEnding'] ?? ($r['FiscalDateEnding'] ?? ''), // YYYY-MM-DD
                    'estimate'         => $r['estimate']         ?? ($r['Estimate'] ?? null),
                    'currency'         => $r['currency']         ?? ($r['Currency'] ?? ''),
                    'time'             => $r['time']             ?? ($r['Time'] ?? ''), // biasanya kosong
                ];
            })
            ->values()
            ->all();
    }

    private function sanitizeBom(string $s): string
    {
        return strncmp($s, "\xEF\xBB\xBF", 3) === 0 ? substr($s, 3) : $s;
    }

    private function parseCsvToAssoc(string $csv): array
    {
        $csv = str_replace(["\r\n", "\r"], "\n", $csv);
        $lines = array_values(array_filter(explode("\n", $csv), fn($x) => trim($x) !== ''));
        if (count($lines) < 2) return [];

        $headers = str_getcsv(array_shift($lines));
        $rows = [];
        foreach ($lines as $line) {
            $cols = str_getcsv($line);
            if (count($cols) !== count($headers)) continue;
            $row = [];
            for ($i = 0; $i < count($headers); $i++) $row[$headers[$i]] = $cols[$i];
            $rows[] = $row;
        }
        return $rows;
    }
}
