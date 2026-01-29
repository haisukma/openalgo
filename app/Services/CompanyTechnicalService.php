<?php

namespace App\Services;

use App\Services\Interfaces\CompanyTechnicalServiceInterface;
use App\Repositories\Interfaces\CompanyTechnicalRepositoryInterface;

class CompanyTechnicalService implements CompanyTechnicalServiceInterface
{
    private const MA_PERIODS = [5, 10, 20, 50, 100, 200];

    public function __construct(
        protected CompanyTechnicalRepositoryInterface $repo
    ) {}

    public function getAll(string $symbol, string $frame = '1d'): array
    {
        $series = $this->repo->getSeries($symbol, $frame);
        if (!$series) return ['consensus' => [], 'movingAverages' => [], 'indicators' => [], 'pivot' => []];

        $last     = $series[0];
        $priceNow = (float) $last['close'];

        $movingAverages = $this->buildMovingAverages($series, $priceNow);
        $indicators     = $this->buildIndicators($series);
        $pivot          = $this->buildPivots($last);

        $consMA  = $this->consensusFromMAs($movingAverages);
        $consTA  = $this->consensusFromIndicators($indicators);
        $consAll = $this->mergeConsensus($consMA, $consTA);

        return [
            'consensus'       => ['overall' => $consAll, 'ma' => $consMA, 'ta' => $consTA],
            'movingAverages'  => $movingAverages,
            'indicators'      => $indicators,
            'pivot'           => $pivot,
        ];
    }

    /* ================== MA ================== */
    private function buildMovingAverages(array $series, float $priceNow): array
    {
        // gunakan urutan kronologis (oldest -> newest)
        $seriesAsc = array_reverse($series);
        $closes    = array_column($seriesAsc, 'close');

        $out = [];
        foreach ([5, 10, 20, 50, 100, 200] as $p) {
            $smaSeries = $this->sma($closes, $p);   // diasumsikan oldest->newest
            $emaSeries = $this->ema($closes, $p);

            $smaLast = $this->tail($smaSeries);     // nilai TERBARU
            $emaLast = $this->tail($emaSeries);

            $act = $priceNow > $emaLast ? 'Buy' : ($priceNow < $emaLast ? 'Sell' : 'Neutral');

            $out[] = [
                'period' => "MA{$p}",
                'simple' => round($smaLast, 2),
                'exp'    => round($emaLast, 2),
                'action' => $act,
            ];
        }
        return $out;
    }


    /* ================== Indicators ================== */
    private function buildIndicators(array $series): array
    {
        // oldest -> newest
        $seriesAsc = array_reverse($series);
        $closes = array_column($seriesAsc, 'close');
        $highs  = array_column($seriesAsc, 'high');
        $lows   = array_column($seriesAsc, 'low');

        $rsi14     = $this->tail($this->rsi($closes, 14));
        $stochArr  = $this->stoch($highs, $lows, $closes, 9, 6);
        $stoch     = $stochArr ? $stochArr[array_key_last($stochArr)] : ['k' => 0, 'd' => 0];
        $stochrsi  = $this->tail($this->stochRsi($closes, 14));

        $macdArr   = $this->macd($closes, 12, 26, 9);
        $macd      = $macdArr ? $macdArr[array_key_last($macdArr)] : ['macd' => 0, 'signal' => 0, 'hist' => 0];

        $adx14     = $this->tail($this->adx($highs, $lows, $closes, 14));
        $wpr14     = $this->tail($this->williamsR($highs, $lows, $closes, 14));
        $cci14     = $this->tail($this->cci($highs, $lows, $closes, 14));
        $atr14     = $this->tail($this->atr($highs, $lows, $closes, 14));
        $ult       = $this->tail($this->ultimateOsc($highs, $lows, $closes));
        $roc10     = $this->tail($this->roc($closes, 10));

        return [
            ['name' => 'RSI (14)',            'value' => round($rsi14, 2),               'action' => $this->actRsi($rsi14)],
            ['name' => 'STOCH (9,6)',         'value' => round($stoch['k'], 2),          'action' => $this->actStoch($stoch['k'])],
            ['name' => 'STOCHRSI (14)',       'value' => round($stochrsi * 100, 2),        'action' => $this->actStoch($stochrsi * 100)],
            ['name' => 'MACD (12,26)',        'value' => round($macd['macd'], 2),        'action' => $this->actMacd($macd)],
            ['name' => 'ADX (14)',            'value' => round($adx14, 2),               'action' => $this->actAdx($adx14)],
            ['name' => 'Williams %R',         'value' => round($wpr14, 2),               'action' => $this->actWpr($wpr14)],
            ['name' => 'CCI (14)',            'value' => round($cci14, 2),               'action' => $this->actCci($cci14)],
            ['name' => 'ATR (14)',            'value' => round($atr14, 2),               'action' => '—'],
            ['name' => 'Ultimate Oscillator', 'value' => round($ult, 2),                 'action' => $this->actUltimate($ult)],
            ['name' => 'ROC (10)',            'value' => round($roc10, 2),               'action' => $this->actRoc($roc10)],
        ];
    }


    /* ================== Pivot ================== */
    private function buildPivots(array $bar): array
    {
        $h = $bar['high'];
        $l = $bar['low'];
        $c = $bar['close'];
        $p = ($h + $l + $c) / 3;

        $classic = [
            's3' => round($l - 2 * ($h - $p), 2),
            's2' => round($p - ($h - $l), 2),
            's1' => round(2 * $p - $h, 2),
            'pivot' => round($p, 2),
            'r1' => round(2 * $p - $l, 2),
            'r2' => round($p + ($h - $l), 2),
            'r3' => round($h + 2 * ($p - $l), 2),
        ];
        $range = $h - $l;
        $fib = [
            's3' => round($p - 1.000 * $range, 2),
            's2' => round($p - 0.618 * $range, 2),
            's1' => round($p - 0.382 * $range, 2),
            'pivot' => round($p, 2),
            'r1' => round($p + 0.382 * $range, 2),
            'r2' => round($p + 0.618 * $range, 2),
            'r3' => round($p + 1.000 * $range, 2),
        ];
        return ['classic' => $classic, 'fibonacci' => $fib];
    }

    /* ================== Consensus ================== */
    private function consensusFromMAs(array $mas): array
    {
        $b = $n = $s = 0;
        foreach ($mas as $r) {
            $r['action'] === 'Buy' && $b++;
            $r['action'] === 'Sell' && $s++;
            $r['action'] === 'Neutral' && $n++;
        }
        return ['bearish' => $s, 'neutral' => $n, 'bullish' => $b];
    }
    private function consensusFromIndicators(array $inds): array
    {
        $b = $n = $s = 0;
        foreach ($inds as $r) {
            $r['action'] === 'Buy' && $b++;
            $r['action'] === 'Sell' && $s++;
            $r['action'] === 'Neutral' && $n++;
        }
        return ['bearish' => $s, 'neutral' => $n, 'bullish' => $b];
    }
    private function mergeConsensus(array $a, array $b): array
    {
        return ['bearish' => ($a['bearish'] ?? 0) + ($b['bearish'] ?? 0), 'neutral' => ($a['neutral'] ?? 0) + ($b['neutral'] ?? 0), 'bullish' => ($a['bullish'] ?? 0) + ($b['bullish'] ?? 0)];
    }

    /* ================== Math helpers (SMA/EMA/RSI/MACD/… ) ================== */
    private function last(array $arr, $key = null)
    {
        if (!$arr) return 0;
        $v = end($arr);
        return $key ? ($v[$key] ?? 0) : $v;
    }
    private function sma(array $v, int $p): array
    {
        $o = [];
        $n = count($v);
        for ($i = $p - 1; $i < $n; $i++) {
            $s = 0;
            for ($j = $i - $p + 1; $j <= $i; $j++) $s += $v[$j];
            $o[] = $s / $p;
        }
        return $o;
    }
    private function ema(array $v, int $p): array
    {
        $o = [];
        $k = 2 / ($p + 1);
        $e = null;
        foreach ($v as $i => $px) {
            $e = $e === null ? $px : ($px * $k + $e * (1 - $k));
            if ($i >= $p - 1) $o[] = $e;
        }
        return $o;
    }
    private function rma(array $v, int $p): array
    {
        $o = [];
        $a = null;
        foreach ($v as $i => $x) {
            if ($i < $p - 1) {
                $a = $a === null ? $x : ($a + $x);
                if ($i == $p - 2) $a /= $p;
                continue;
            }
            $a = $a === null ? $x : (($a * ($p - 1) + $x) / $p);
            $o[] = $a;
        }
        return $o;
    }
    private function rsi(array $c, int $p = 14): array
    {
        $g = [];
        $l = [];
        $o = [];
        for ($i = 1; $i < count($c); $i++) {
            $d = $c[$i] - $c[$i - 1];
            $g[] = max(0, $d);
            $l[] = max(0, -$d);
        }
        $ag = array_sum(array_slice($g, 0, $p)) / $p;
        $al = array_sum(array_slice($l, 0, $p)) / $p;
        for ($i = $p; $i < count($g); $i++) {
            if ($i > $p) {
                $ag = (($ag * ($p - 1)) + $g[$i]) / $p;
                $al = (($al * ($p - 1)) + $l[$i]) / $p;
            }
            $rs = $al == 0 ? 0 : $ag / $al;
            $o[] = $al == 0 ? 100 : 100 - (100 / (1 + $rs));
        }
        return $o;
    }
    private function macd(array $c, int $f = 12, int $s = 26, int $sig = 9): array
    {
        $ef = $this->ema($c, $f);
        $es = $this->ema($c, $s);
        $len = min(count($ef), count($es));
        $m = [];
        for ($i = 0; $i < $len; $i++) {
            $m[] = $ef[count($ef) - $len + $i] - $es[count($es) - $len + $i];
        }
        $sigArr = $this->ema($m, $sig);
        $h = [];
        $k = min(count($m), count($sigArr));
        for ($i = 0; $i < $k; $i++) {
            $h[] = $m[count($m) - $k + $i] - $sigArr[count($sigArr) - $k + $i];
        }
        return array_map(fn($i) => ['macd' => $m[$i], 'signal' => $sigArr[$i] ?? 0, 'hist' => $h[$i] ?? 0], array_keys($h));
    }
    private function stoch(array $h, array $l, array $c, int $kp = 9, int $dp = 6): array
    {
        $K = [];
        $n = count($c);
        for ($i = $kp - 1; $i < $n; $i++) {
            $hh = max(array_slice($h, $i - $kp + 1, $kp));
            $ll = min(array_slice($l, $i - $kp + 1, $kp));
            $K[] = ($hh == $ll) ? 0 : 100 * ($c[$i] - $ll) / ($hh - $ll);
        }
        $D = $this->sma($K, $dp);
        $out = [];
        $len = min(count($K), count($D));
        for ($i = 0; $i < $len; $i++) {
            $out[] = ['k' => $K[count($K) - $len + $i], 'd' => $D[$i]];
        }
        return $out;
    }
    private function stochRsi(array $c, int $p = 14): array
    {
        $r = $this->rsi($c, $p);
        $o = [];
        $n = count($r);
        for ($i = $p - 1; $i < $n; $i++) {
            $s = array_slice($r, $i - $p + 1, $p);
            $min = min($s);
            $max = max($s);
            $o[] = ($max == $min) ? 0 : ($r[$i] - $min) / ($max - $min);
        }
        return $o;
    }
    private function adx(array $h, array $l, array $c, int $p = 14): array
    {
        $tr = [];
        $pDM = [];
        $mDM = [];
        for ($i = 1; $i < count($c); $i++) {
            $up = $h[$i] - $h[$i - 1];
            $dn = $l[$i - 1] - $l[$i];
            $pDM[] = ($up > $dn && $up > 0) ? $up : 0;
            $mDM[] = ($dn > $up && $dn > 0) ? $dn : 0;
            $tr[] = max($h[$i] - $l[$i], abs($h[$i] - $c[$i - 1]), abs($l[$i] - $c[$i - 1]));
        }
        $atr = $this->rma($tr, $p);
        $pDI = array_map(fn($a, $b) => $b ? 100 * $a / $b : 0, $this->rma($pDM, $p), $atr);
        $mDI = array_map(fn($a, $b) => $b ? 100 * $a / $b : 0, $this->rma($mDM, $p), $atr);
        $dx = [];
        $len = min(count($pDI), count($mDI));
        for ($i = 0; $i < $len; $i++) {
            $P = $pDI[$i];
            $M = $mDI[$i];
            $dx[] = ($P + $M == 0) ? 0 : 100 * abs($P - $M) / ($P + $M);
        }
        return $this->rma($dx, $p);
    }
    private function williamsR(array $h, array $l, array $c, int $p = 14): array
    {
        $o = [];
        $n = count($c);
        for ($i = $p - 1; $i < $n; $i++) {
            $hh = max(array_slice($h, $i - $p + 1, $p));
            $ll = min(array_slice($l, $i - $p + 1, $p));
            $o[] = ($hh == $ll) ? 0 : -100 * ($hh - $c[$i]) / ($hh - $ll);
        }
        return $o;
    }
    private function cci(array $h, array $l, array $c, int $p = 14): array
    {
        $tp = [];
        foreach ($c as $i => $v) {
            $tp[] = ($h[$i] + $l[$i] + $v) / 3;
        }
        $sma = $this->sma($tp, $p);
        $o = [];
        for ($i = $p - 1; $i < count($tp); $i++) {
            $slice = array_slice($tp, $i - $p + 1, $p);
            $md = array_sum(array_map(fn($x) => abs($x - ($sma[$i - $p + 1] ?? 0)), $slice)) / $p;
            $o[] = $md == 0 ? 0 : ($tp[$i] - ($sma[$i - $p + 1] ?? 0)) / (0.015 * $md);
        }
        return $o;
    }
    private function atr(array $h, array $l, array $c, int $p = 14): array
    {
        $tr = [];
        for ($i = 1; $i < count($c); $i++) {
            $tr[] = max($h[$i] - $l[$i], abs($h[$i] - $c[$i - 1]), abs($l[$i] - $c[$i - 1]));
        }
        return $this->rma($tr, $p);
    }
    private function ultimateOsc(array $h, array $l, array $c, int $s1 = 7, int $s2 = 14, int $s3 = 28): array
    {
        $bp = [];
        $tr = [];
        for ($i = 1; $i < count($c); $i++) {
            $bp[] = $c[$i] - min($l[$i], $c[$i - 1]);
            $tr[] = max($h[$i], $c[$i - 1]) - min($l[$i], $c[$i - 1]);
        }
        $sum = function ($a, $p) {
            $o = [];
            for ($i = $p - 1; $i < count($a); $i++) {
                $o[] = array_sum(array_slice($a, $i - $p + 1, $p));
            }
            return $o;
        };
        $bp7 = $sum($bp, $s1);
        $tr7 = $sum($tr, $s1);
        $bp14 = $sum($bp, $s2);
        $tr14 = $sum($tr, $s2);
        $bp28 = $sum($bp, $s3);
        $tr28 = $sum($tr, $s3);
        $len = min(count($bp7), count($tr7), count($bp14), count($tr14), count($bp28), count($tr28));
        $o = [];
        for ($i = 0; $i < $len; $i++) {
            $u = 100 * ((4 * ($tr7[$i] ? $bp7[$i] / $tr7[$i] : 0)) + (2 * ($tr14[$i] ? $bp14[$i] / $tr14[$i] : 0)) + (1 * ($tr28[$i] ? $bp28[$i] / $tr28[$i] : 0))) / 7;
            $o[] = $u;
        }
        return $o;
    }
    private function roc(array $c, int $p = 10): array
    {
        $o = [];
        for ($i = $p; $i < count($c); $i++) {
            $prev = $c[$i - $p];
            $o[] = $prev == 0 ? 0 : (($c[$i] - $prev) / $prev) * 100;
        }
        return $o;
    }

    /* ================== Action rules ================== */
    private function actRsi(float $v): string
    {
        return $v >= 70 ? 'Sell' : ($v <= 30 ? 'Buy' : 'Neutral');
    }
    private function actStoch(float $v): string
    {
        return $v >= 80 ? 'Sell' : ($v <= 20 ? 'Buy' : 'Neutral');
    }
    private function actMacd(array $m): string
    {
        $h = $m['hist'] ?? 0;
        return $h > 0 ? 'Buy' : ($h < 0 ? 'Sell' : 'Neutral');
    }
    private function actAdx(float $v): string
    {
        return 'Neutral';
    } // ADX = kekuatan trend
    private function actWpr(float $v): string
    {
        return $v <= -80 ? 'Buy' : ($v >= -20 ? 'Sell' : 'Neutral');
    }
    private function actCci(float $v): string
    {
        return $v >= 100 ? 'Sell' : ($v <= -100 ? 'Buy' : 'Neutral');
    }
    private function actUltimate(float $v): string
    {
        return $v >= 70 ? 'Sell' : ($v <= 30 ? 'Buy' : 'Neutral');
    }
    private function actRoc(float $v): string
    {
        return $v > 0 ? 'Buy' : ($v < 0 ? 'Sell' : 'Neutral');
    }


    private function tail(array $arr, $default = 0)
    {
        if (!$arr) return $default;
        return $arr[array_key_last($arr)];
    }
}
