<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Interfaces\CompanyAiAnalysisServiceInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Service AI Analysis
 * - Pakai App\Services\AlphaVantageClient milikmu untuk indikator
 * - Cache snapshot gabungan per-symbol (TTL dari env/config)
 * - Panggil OpenAI /v1/responses langsung (opsional cache hasil)
 */
final class CompanyAiAnalysisService implements CompanyAiAnalysisServiceInterface
{
    public function __construct(
        private readonly AlphaVantageClient $av
    ) {}

    /** @inheritDoc */
    public function buildSnapshot(string $symbol): array
    {
        $symbol = strtoupper(trim($symbol));

        $ttl = (int) (config('ai_analysis.snapshot_ttl') ?? env('AI_SNAPSHOT_CACHE_TTL', 90));
        $key = "ai:snapshot:{$symbol}";

        return Cache::remember($key, $ttl, function () use ($symbol) {
            $out = [
                'errors'   => [],
                'overview' => ['Symbol' => $symbol], // overview lengkap dari lokal di controller
                'vwap'     => null,
                'macd'     => null,
                'rsi'      => null,
                'bbands'   => null,
            ];

            // VWAP 15m
            $vw = $this->av->vwap($symbol, '15min');
            if (($vw['ok'] ?? false) && isset($vw['latest'])) $out['vwap'] = $vw['latest'];
            else $out['errors'][] = 'VWAP: ' . ($vw['error'] ?? 'unknown error');

            // MACD daily / open
            $mc = $this->av->macd($symbol, 'daily', 'open');
            if (($mc['ok'] ?? false) && isset($mc['latest'])) $out['macd'] = $mc['latest'];
            else $out['errors'][] = 'MACD: ' . ($mc['error'] ?? 'unknown error');

            // RSI weekly 10 / open
            $ri = $this->av->rsi($symbol, 'weekly', 10, 'open');
            if (($ri['ok'] ?? false) && isset($ri['latest'])) $out['rsi'] = $ri['latest'];
            else $out['errors'][] = 'RSI: ' . ($ri['error'] ?? 'unknown error');

            // BBANDS weekly 5 / close / 3σ
            $bb = $this->av->bbands($symbol, 'weekly', 5, 'close', 3, 3);
            if (($bb['ok'] ?? false) && isset($bb['latest'])) $out['bbands'] = $bb['latest'];
            else $out['errors'][] = 'BBANDS: ' . ($bb['error'] ?? 'unknown error');

            return $out;
        });
    }

    /** @inheritDoc */
    public function formatSnapshotForPrompt(array $snap): string
    {
        $ov = $snap['overview'] ?? [];
        $vw = $snap['vwap']     ?? [];
        $mc = $snap['macd']     ?? [];
        $ri = $snap['rsi']      ?? [];
        $bb = $snap['bbands']   ?? [];

        $l = static fn($x) => ($x === null || $x === '') ? 'n/a' : (string) $x;

        $lines = [];
        if ($ov) $lines[] = 'Symbol: ' . $l($ov['Symbol'] ?? '');
        if ($vw) $lines[] = 'VWAP(15m) latest @ ' . $l($vw['vwap'] ?? null) . ' [' . $l($vw['timestamp'] ?? null) . ']';
        if ($mc) $lines[] = 'MACD(daily/open): MACD ' . $l($mc['macd'] ?? null)
            . ', Signal ' . $l($mc['macd_signal'] ?? null)
            . ', Hist '   . $l($mc['macd_hist'] ?? null)
            . ' [' . $l($mc['timestamp'] ?? null) . ']';
        if ($ri) $lines[] = 'RSI(weekly/10/open): ' . $l($ri['rsi'] ?? null) . ' [' . $l($ri['timestamp'] ?? null) . ']';
        if ($bb) $lines[] = 'BBANDS(weekly/5/3σ): U ' . $l($bb['upper'] ?? null)
            . ' | M ' . $l($bb['middle'] ?? null)
            . ' | L ' . $l($bb['lower'] ?? null)
            . ' [' . $l($bb['timestamp'] ?? null) . ']';

        return $lines
            ? "Alpha Vantage Snapshot:\n- " . implode("\n- ", $lines)
            : "(No Alpha Vantage indicators available)";
    }

    /** @inheritDoc */
    public function buildAnalysisPrompt(string $ticker, string $avContext = ''): string
    {
        $ticker = strtoupper(trim($ticker));
        $ctx = $avContext ? "\n\n" . trim($avContext) . "\n" : "\n";

        return <<<PROMPT
You are a professional stock market analyst. Analyze the stock {$ticker} and provide a structured analysis for Swing Trading, Day Trading, and Scalping.
Base your analysis on technical indicators (EMA, RSI, MACD, Bollinger Bands, VWAP, Volume, Support & Resistance), options data (if available), and market sentiment.
Use the numeric context below to anchor your analysis:

{$ctx}
Format your answer exactly as follows:

### 📊 Stock: {$ticker}

#### 1. Swing Trading (2–10 days hold)
- **Trend Outlook:** [bullish/bearish/neutral]
- **Buy Zone:** $[entry range]
- **Target Profit:** $[target levels]
- **Stop Loss:** $[level]
- **Indicators Used:** [e.g., EMA 50/200, RSI divergence, MACD crossover]
- **Strategy:** [Breakout / Pullback / Trend continuation]
- **Analyst Note:** [1–2 sentence summary of swing setup]

#### 2. Day Trading (intraday)
- **Entry Signal:** [range or condition]
- **Exit Levels:** [target + stop loss intraday]
- **Timeframe Used:** [5min / 15min / 1h]
- **Indicators Used:** [VWAP, RSI, MACD, volume spikes]
- **Strategy:** [Momentum / Reversal / VWAP bounce]
- **Analyst Note:** [1–2 sentence summary of day trade idea]

#### 3. Scalping (ultra-short, minutes)
- **Entry Condition:** [e.g., EMA 9 crossing EMA 21, VWAP test, Level 2 bid/ask strength]
- **Target per Trade:** [in % or $]
- **Stop Loss:** [tight risk rule]
- **Timeframe Used:** [1min / 3min / 5min]
- **Strategy:** [Momentum scalp / Mean reversion scalp]
- **Analyst Note:** [quick setup idea]

###  Summary Table
| Trading Style | Entry Zone | Target Zone | Stop Loss | Strategy |
|---|---|---|---|---|
| Swing Trading | [value] | [value] | [value] | [value] |
| Day Trading | [value] | [value] | [value] | [value] |
| Scalping | [value] | [value] | [value] | [value] |

IMPORTANT:
- Use recent price action and common technical levels (support/resistance).
- Be concise, numeric where possible, and avoid generic phrases.
PROMPT;
    }

    /** @inheritDoc */
    public function buildOutputSkeleton(string $ticker): string
    {
        $ticker = strtoupper(trim($ticker));
        return <<<OUT
### 📊 Stock: {$ticker}

#### 1. Swing Trading (2–10 days hold)
- **Trend Outlook:** 
- **Buy Zone:** 
- **Target Profit:** 
- **Stop Loss:** 
- **Indicators Used:** 
- **Strategy:** 
- **Analyst Note:** 

#### 2. Day Trading (intraday)
- **Entry Signal:** 
- **Exit Levels:** 
- **Timeframe Used:** 
- **Indicators Used:** 
- **Strategy:** 
- **Analyst Note:** 

#### 3. Scalping (ultra-short, minutes)
- **Entry Condition:** 
- **Target per Trade:** 
- **Stop Loss:** 
- **Timeframe Used:** 
- **Strategy:** 
- **Analyst Note:** 

###  Summary Table
| Trading Style | Entry Zone | Target Zone | Stop Loss | Strategy |
|---|---|---|---|---|
| Swing Trading |  |  |  |  |
| Day Trading |  |  |  |  |
| Scalping |  |  |  |  |
OUT;
    }

    /** @inheritDoc */
    public function callOpenAIResponses(string $prompt, string $model, int $maxTokens = 1200): array
    {
        $apiKey = config('openai.key') ?? env('OPENAI_API_KEY');
        $base   = rtrim(config('openai.base', env('OPENAI_BASE_URL', 'https://api.openai.com')), '/');
        $model  = $model ?: (config('openai.model') ?? env('OPENAI_MODEL', 'gpt-4o-mini'));

        if (!$apiKey) {
            return ['ok' => false, 'error' => 'OPENAI_API_KEY is missing'];
        }

        $ttl = (int) (config('ai_analysis.openai_cache_ttl') ?? env('AI_OPENAI_CACHE_TTL', 0));

        $runner = function () use ($base, $apiKey, $prompt, $model, $maxTokens) {
            $payload = [
                'model'             => $model,
                'input'             => $prompt,
                'max_output_tokens' => $maxTokens,
            ];

            $res = Http::withToken($apiKey)
                ->timeout(60)
                ->acceptJson()
                ->post($base . '/v1/responses', $payload);

            if (!$res->ok()) {
                $data = $res->json();
                $msg  = $data['error']['message'] ?? ('HTTP ' . $res->status());
                return ['ok' => false, 'error' => $msg, 'raw' => $data];
            }

            $data = $res->json();
            $text = '';

            if (isset($data['output'][0]['content'])) {
                foreach ($data['output'][0]['content'] as $part) {
                    if (($part['type'] ?? '') === 'output_text' && isset($part['text'])) {
                        $text .= $part['text'];
                    }
                }
            }
            if (!$text && isset($data['content'][0]['text'])) {
                $text = $data['content'][0]['text'];
            }

            return ['ok' => true, 'text' => trim((string) $text), 'raw' => $data];
        };

        if ($ttl > 0) {
            $key = 'ai:openai:' . md5(json_encode([$model, $maxTokens, $prompt], JSON_UNESCAPED_UNICODE));
            return Cache::remember($key, $ttl, $runner);
        }

        return $runner();
    }
}
