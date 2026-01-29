<?php

namespace App\Repositories;

use App\Repositories\Interfaces\InsiderRepositoryInterface;
use Illuminate\Support\Facades\DB;

class InsiderRepository implements InsiderRepositoryInterface
{
    protected string $table = 'md_insider_trader';

    /**
     * Ambil semua insider trading dan format untuk view
     */
    public function getAllInsiderOverview(): array
    {
        $rows = DB::table($this->table)
            ->orderByDesc('transaction_date')
            ->get();

        $grouped = $rows->groupBy('symbol_id')->map(function ($items, $symbolId) {

            // Ambil ticker dari tabel md_symbols
            $symbolName = DB::table('md_symbols')
                ->where('id', $symbolId)
                ->value('symbol') ?? 'UNKNOWN';

            $buyCount  = $items->where('transaction_type', 'Informative Buy')->count();
            $sellCount = $items->where('transaction_type', 'Informative Sell')->count();

            $signal = 'Neutral';
            if ($buyCount > $sellCount) $signal = 'Positive';
            elseif ($sellCount > $buyCount) $signal = 'Negative';

            return (object)[
                'ticker' => $symbolName,
                'trending_since' => $items->min('transaction_date'),
                'price' => 0,
                'price_change' => '-',
                'signal_insider' => $signal,
                'strategies' => $signal === 'Positive' ? 'Buy and Hold' : ($signal === 'Negative' ? 'Sell Signal' : 'Wait'),
                'market_cap' => '-',
                'signal_reasoning' => "Based on {$buyCount} buys and {$sellCount} sells by insiders.",
                'activities' => $items->map(function ($tx) {
                    return (object)[
                        'executive' => $tx->executive,
                        'executive_title' => $tx->executive_title,
                        'transaction_date' => $tx->transaction_date,
                        'shares' => $tx->shares,
                        'share_price' => $tx->transaction_value / ($tx->shares ?: 1),
                        'acquisition_or_disposal' => $tx->transaction_type === 'Informative Buy' ? 'A' : 'D'
                    ];
                })->values()->toArray(),
            ];
        });

        return $grouped->values()->toArray();
    }
}
