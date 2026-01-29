<?php

namespace App\Repositories;

use App\Models\MdTechnicalAnalysisScreener;
use App\Models\MdSymbol;
use App\Repositories\Interfaces\TechnicalAnalysisScreenerRepositoryInterface;
use Illuminate\Support\Facades\DB;

class TechnicalAnalysisScreenerRepository implements TechnicalAnalysisScreenerRepositoryInterface
{
    protected MdTechnicalAnalysisScreener $model;

    public function __construct(MdTechnicalAnalysisScreener $model)
    {
        $this->model = $model;
    }

    protected function priceSqlExpr()
    {
        $clean = "TRIM(REPLACE(REPLACE(REPLACE(REPLACE(price,'$',''),',',''),' ',''),'%',''))";
        return "(CASE WHEN {$clean} RLIKE '^[0-9\\.]+$' THEN CAST({$clean} AS DECIMAL(30,6)) ELSE NULL END)";
    }

    protected function marketCapSqlExpr()
    {
        $clean = "TRIM(REPLACE(REPLACE(REPLACE(REPLACE(market_cap,'$',''),',',''),' ',''),'%',''))";

        return "(
            CASE
                WHEN {$clean} RLIKE '^[0-9\\.]+[Bb]$' THEN CAST(REPLACE({$clean}, 'B', '') AS DECIMAL(30,6)) * 1000000000
                WHEN {$clean} RLIKE '^[0-9\\.]+[Mm]$' THEN CAST(REPLACE({$clean}, 'M', '') AS DECIMAL(30,6)) * 1000000
                WHEN {$clean} RLIKE '^[0-9\\.]+[Kk]$' THEN CAST(REPLACE({$clean}, 'K', '') AS DECIMAL(30,6)) * 1000
                WHEN {$clean} RLIKE '^[0-9\\.]+$' THEN CAST({$clean} AS DECIMAL(30,6))
                ELSE NULL
            END
        )";
    }

    public function dataTables($request)
    {
        $query = $this->model->newQuery()
            ->leftJoin('md_symbols', 'md_technical_analysis_screener.symbol_id', '=', 'md_symbols.id')
            ->select('md_technical_analysis_screener.*', 'md_symbols.symbol as ticker', 'md_symbols.sector');

        // GLOBAL SEARCH
        if ($search = $request->input('search.value')) {
            $query->where(function ($q) use ($search) {
                $q->where('md_symbols.symbol', 'like', "%$search%")
                  ->orWhere('md_technical_analysis_screener.technical_analysis_score', 'like', "%$search%")
                  ->orWhere('md_technical_analysis_screener.analyst_price_target', 'like', "%$search%");
            });
        }

        // FILTERS
        if ($request->filled('symbol')) {
            $query->where('md_symbols.symbol', 'like', "%{$request->symbol}%");
        }
        if ($request->filled('sector')) {
            $query->where('md_symbols.sector', $request->sector);
        }
        if ($request->filled('technical_score')) {
            $query->where('md_technical_analysis_screener.technical_analysis_score', $request->technical_score);
        }

        // PRICE RANGE
        $priceExpr = $this->priceSqlExpr();
        if ($request->filled('price_min')) {
            $query->whereRaw("{$priceExpr} >= ?", [(float)$request->price_min]);
        }
        if ($request->filled('price_max')) {
            $query->whereRaw("{$priceExpr} <= ?", [(float)$request->price_max]);
        }

        // MARKET CAP RANGE
        $mcExpr = $this->marketCapSqlExpr();
        if ($request->filled('marketcap_min')) {
            $query->whereRaw("{$mcExpr} >= ?", [(float)$request->marketcap_min]);
        }
        if ($request->filled('marketcap_max')) {
            $query->whereRaw("{$mcExpr} <= ?", [(float)$request->marketcap_max]);
        }

        // TOTAL RECORDS
        $recordsTotal = $this->model->count();
        $recordsFiltered = (clone $query)->count();

        // ORDERING
        $order = $request->input('order', []);
        if (!empty($order)) {
            $colIdx = intval($order[0]['column']);
            $dir = $order[0]['dir'] === 'asc' ? 'asc' : 'desc';
            $map = [
                0 => 'md_symbols.symbol',
                1 => $priceExpr,
                2 => 'md_technical_analysis_screener.moving_average_score',
                3 => 'md_technical_analysis_screener.technical_analysis_score',
                4 => 'md_technical_analysis_screener.oscillators_score',
                5 => 'md_technical_analysis_screener.analyst_price_target',
                6 => 'md_technical_analysis_screener.analyst_consensus',
                7 => $mcExpr
            ];
            if (isset($map[$colIdx])) {
                $expr = $map[$colIdx];
                if (preg_match('/[()]/', $expr)) {
                    $query->orderByRaw("$expr $dir");
                } else {
                    $query->orderBy($expr, $dir);
                }
            }
        } else {
            $query->orderBy('md_technical_analysis_screener.id', 'desc');
        }

        // PAGINATION
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);
        $rows = $query->skip($start)->take($length)->get();

        // --- Semua ticker dari MdSymbol ---
        $existingTickers = MdSymbol::pluck('symbol')->toArray();

        // --- Prepare array murni agar hasLink muncul ---
        $rowsArray = $rows->map(function ($r) use ($existingTickers) {
            $symbolText = $r->ticker ?? null;
            $hasLink = $symbolText && in_array($symbolText, $existingTickers);
            return [
                'symbol_text' => $symbolText,
                'symbol_link' => $hasLink ? url('companyoverview/' . $symbolText) : null,
                'hasLink' => $hasLink,
                'price' => $r->price,
                'moving_average_score' => $r->moving_average_score,
                'technical_analysis_score' => $r->technical_analysis_score,
                'oscillators_score' => $r->oscillators_score,
                'analyst_price_target' => $r->analyst_price_target,
                'analyst_consensus' => $r->analyst_consensus,
                'formatted_market_cap' => $r->market_cap,
            ];
        })->toArray();

        return [
            'draw' => intval($request->input('draw', 1)),
            'recordsTotal' => intval($recordsTotal),
            'recordsFiltered' => intval($recordsFiltered),
            'data' => $rowsArray,
        ];
    }

    public function getAll(array $filters = [], int $perPage = 20)
    {
        $query = $this->model->newQuery()->with(['symbol']);
        if (!empty($filters['symbol'])) {
            $query->whereHas('symbol', fn($q) => $q->where('symbol', 'like', "%{$filters['symbol']}%"));
        }
        return $query->paginate($perPage);
    }
}
