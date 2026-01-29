<?php
// app/Repositories/NewsSentimentRepository.php ..

namespace App\Repositories;

use App\Repositories\Interfaces\NewsSentimentRepositoryInterface;
use App\Services\AlphaVantageClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Carbon\Carbon;

class NewsSentimentRepository implements NewsSentimentRepositoryInterface
{
    public function __construct(private AlphaVantageClient $alpha) {}

    public function getData(string $symbol, array $opts = []): array
    {
        $symbol = strtoupper(trim($symbol));
        $limit  = (int)($opts['limit'] ?? 50);
        $sort   = strtoupper($opts['sort'] ?? 'LATEST');
        $topics = $opts['topics'] ?? null;

        $cacheKey = "news_sentiment:v2:{$symbol}:{$limit}:{$sort}:" . md5((string)$topics);

        // Simpan full payload mentah agar bisa di-inspect jika perlu
        $raw = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($symbol, $limit, $sort, $topics) {
            $res = $this->alpha->newsSentiment($symbol, $limit, $sort, $topics);
            if (!$res['ok']) {
                // kamu bisa lempar exception kalau mau
                return [
                    'feed' => [],
                    'items' => null,
                    'sentiment_score_definition' => null,
                    'relevance_score_definition' => null,
                    '_error' => $res['error'] ?? 'unknown'
                ];
            }
            return $res['data'] ?? [];
        });

        $feed = $raw['feed'] ?? [];

        // ringkasan
        $summary = [
            'total'     => count($feed),
            'bullish'   => 0,
            'bearish'   => 0,
            'neutral'   => 0,
            'avg_score' => null,
        ];

        $scores = [];
        $items  = [];

        foreach ($feed as $row) {
            // ambil skor khusus ticker utama, fallback overall
            $tickerRow = collect($row['ticker_sentiment'] ?? [])
                ->first(fn($r) => strtoupper($r['ticker'] ?? '') === $symbol);

            $score = $tickerRow['ticker_sentiment_score']
                ?? $row['overall_sentiment_score']
                ?? null;

            $label = $tickerRow['ticker_sentiment_label']
                ?? $row['overall_sentiment_label']
                ?? 'Neutral';

            if ($score !== null) $scores[] = (float)$score;

            $ll = Str::of($label)->lower()->toString();
            if (str_contains($ll, 'bullish')) $summary['bullish']++;
            elseif (str_contains($ll, 'bearish')) $summary['bearish']++;
            else $summary['neutral']++;

            $items[] = $this->normalizeItem($row, $symbol, $tickerRow);
        }

        $summary['avg_score'] = count($scores) ? array_sum($scores) / count($scores) : null;

        return [
            'items'   => $items,
            'summary' => $summary,
            'meta'    => [
                'items'          => $raw['items'] ?? null,
                'sentiment_def'  => $raw['sentiment_score_definition'] ?? null,
                'relevance_def'  => $raw['relevance_score_definition'] ?? null,
                '_error'         => $raw['_error'] ?? null,
            ],
        ];
    }

    private function normalizeItem(array $row, string $symbol, ?array $tickerRow): array
{
    $ts = $row['time_published'] ?? null; // 20250916T214604 (UTC)
    $dt = $ts
        ? \Carbon\Carbon::createFromFormat('Ymd\THis', substr($ts, 0, 15), 'UTC')
        : null;

    // Ambil URL gambar dan konversi ke Base64 jika ada
    $imageBase64 = null;
    if (isset($row['banner_image'])) {
        $imageUrl = $row['banner_image'];
        // Cek apakah URL valid atau bukan
        if (filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            $imageData = @file_get_contents($imageUrl);
            if ($imageData !== false) {
                $imageBase64 = 'data:image/' . pathinfo($imageUrl, PATHINFO_EXTENSION) . ';base64,' . base64_encode($imageData);
            }
        }
    }

    return [
        'title'            => $row['title'] ?? '-',
        'url'              => $row['url'] ?? '#',
        'published_at'     => $dt?->toIso8601String(),
        'published_human'  => $dt?->diffForHumans(),
        'authors'          => $row['authors'] ?? [],
        'summary'          => $row['summary'] ?? null,
        'image'            => $imageBase64,  // Gambar dalam format Base64
        'source'           => $row['source'] ?? null,
        'source_domain'    => $row['source_domain'] ?? null,
        'topics'           => $row['topics'] ?? [],
        'overall_score'    => $row['overall_sentiment_score'] ?? null,
        'overall_label'    => $row['overall_sentiment_label'] ?? null,
        'ticker_score'     => $tickerRow['ticker_sentiment_score'] ?? $row['overall_sentiment_score'] ?? null,
        'ticker_label'     => $tickerRow['ticker_sentiment_label'] ?? $row['overall_sentiment_label'] ?? null,
        'ticker_sentiment' => $row['ticker_sentiment'] ?? [],
    ];
}

}
