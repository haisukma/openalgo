<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Alpha\EarningsCalendarRequest;
use App\Services\Interfaces\EarningsCalendarServiceInterface;
use Carbon\Carbon;
use App\Models\CompanyOverview;
use App\Models\MdSymbol;
use App\Support\AnalystScoring;
use Illuminate\Support\Arr;

class EarningsCalendarLokalController extends Controller
{
    public function __construct(
        private readonly EarningsCalendarServiceInterface $svc,
    ) {}

    public function index(EarningsCalendarRequest $req)
    {
        try {
            $h  = $req->query('horizon', '3month');
            $d  = (int) $req->query('days', 14);
            $dt = $req->query('date');

            $data = $this->svc->getWindow($h, $d, $dt);

            /*
            |--------------------------------------------------------------------------
            | Ambil daftar symbol dari earnings rows
            |--------------------------------------------------------------------------
            */
            $symbols = collect($data['rows'] ?? [])
                ->pluck('symbol')
                ->filter()
                ->map(fn ($s) => strtoupper($s))
                ->unique()
                ->values();

            /*
            |--------------------------------------------------------------------------
            | Tentukan symbol mana yang ADA overview lokal (boleh diklik)
            |--------------------------------------------------------------------------
            */
            $overviewSymbols = MdSymbol::query()
                ->whereIn('symbol', $symbols)
                ->whereHas('overview')
                ->pluck('symbol')
                ->map(fn ($s) => strtoupper($s))
                ->flip(); // set: ['AAPL' => true]

            /*
            |--------------------------------------------------------------------------
            | Ambil data CompanyOverview untuk scoring & market cap
            |--------------------------------------------------------------------------
            */
            $cols = [
                'symbol',
                'market_capitalization',
                'analyst_rating_strong_buy',
                'analyst_rating_buy',
                'analyst_rating_hold',
                'analyst_rating_sell',
                'analyst_rating_strong_sell',
                'quarterly_earnings_growth_yoy',
                'quarterly_revenue_growth_yoy',
                'profit_margin',
                'return_on_equity_ttm',
                'trailing_pe',
                'forward_pe',
                'beta',
            ];

            $overviewMap = CompanyOverview::query()
                ->whereIn('symbol', $symbols)
                ->get($cols)
                ->mapWithKeys(function ($row) use ($cols) {
                    return [
                        strtoupper($row->symbol) => Arr::only($row->toArray(), $cols),
                    ];
                })
                ->all();

            /*
            |--------------------------------------------------------------------------
            | Gabungkan semua data ke rows earnings
            |--------------------------------------------------------------------------
            */
            $rows = collect($data['rows'] ?? [])
                ->map(function ($r) use ($overviewMap, $overviewSymbols) {
                    $sym = isset($r['symbol']) ? strtoupper($r['symbol']) : null;
                    $co  = $sym && isset($overviewMap[$sym]) ? $overviewMap[$sym] : null;

                    // ===== FLAG UTAMA UNTUK BLADE =====
                    $r['has_overview'] = $sym && isset($overviewSymbols[$sym]);

                    // ===== Market Cap normalize =====
                    $mc = $co['market_capitalization'] ?? null;
                    if (is_string($mc)) {
                        $mc = (int) preg_replace('/[^\d]/', '', $mc);
                    } elseif (is_numeric($mc)) {
                        $mc = (int) $mc;
                    } else {
                        $mc = null;
                    }

                    // ===== Analyst Consensus & Smart Score =====
                    $r['market_capitalization'] = $mc;
                    $r['analyst_consensus']     = $co
                        ? AnalystScoring::computeConsensus($co)
                        : null;

                    $epsSurprisePct = $r['eps_surprise_pct'] ?? null;

                    $r['smart_score'] = $co
                        ? AnalystScoring::computeSmartScore($co, $epsSurprisePct)
                        : null;

                    return $r;
                })
                ->values()
                ->all();

            /*
            |--------------------------------------------------------------------------
            | Render view
            |--------------------------------------------------------------------------
            */
            return view('alphavantage.earnings.earning', [
                'horizon'      => $data['horizon'] ?? $h,
                'days'         => $data['days'] ?? $d,
                'source'       => $data['source'] ?? 'local-db',
                'selectedDate' => $data['selectedDate'] ?? $dt,
                'dateGroups'   => $data['byDate'] ?? [],
                'rows'         => $rows,
                'headerDate'   => isset($data['selectedDate'])
                    ? Carbon::parse($data['selectedDate'])->format('M j, Y')
                    : null,
            ]);
        } catch (\Throwable $e) {
            return $this->fallbackResponse(
                $req->query('horizon', '3month'),
                (int) $req->query('days', 14),
                $req->query('date')
            );
        }
    }

    private function fallbackResponse($horizon, $days, $date)
    {
        return view('alphavantage.earnings.earning', [
            'horizon'      => $horizon,
            'days'         => $days,
            'source'       => 'fallback',
            'selectedDate' => $date,
            'dateGroups'   => [],
            'rows'         => [],
            'headerDate'   => $date
                ? Carbon::parse($date)->format('M j, Y')
                : null,
        ]);
    }
}
