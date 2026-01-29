<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Stock;
use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class TradingController extends Controller
{
    public function index()
    {
        $stocks = Stock::all();
        $balance = Auth::user()->virtual_balance;

        $chart_labels = [];
        $chart_prices = [];
        $buy_signals = [];
        $sell_signals = [];

        if ($stocks->count() > 0) {
            $symbol = $stocks[0]->symbol;

            $response = Http::get('https://api.twelvedata.com/time_series', [
                'symbol'     => $symbol,
                'interval'   => '1day',
                'apikey'     => 'e6e50466705f4f9aa0ebee14db475bb3',
                'outputsize' => 150,
            ]);

            $data = $response->json();

            if (isset($data['values'])) {
                $chart_labels = collect($data['values'])->pluck('datetime')->reverse()->toArray();
                $chart_prices = collect($data['values'])->pluck('close')->reverse()->map(fn($v) => floatval($v))->toArray();

                // Hitung SMA30 dan SMA100
                $sma30 = $this->calculateSMA($chart_prices, 30);
                $sma100 = $this->calculateSMA($chart_prices, 100);

                // Deteksi sinyal BUY & SELL
                $start = max(30, 100); // mulai dari index aman
                for ($i = $start + 1; $i < count($chart_prices); $i++) {
                    $prevSMA30 = $sma30[$i - 1] ?? null;
                    $prevSMA100 = $sma100[$i - 1] ?? null;
                    $currSMA30 = $sma30[$i] ?? null;
                    $currSMA100 = $sma100[$i] ?? null;

                    if (is_null($prevSMA30) || is_null($prevSMA100) || is_null($currSMA30) || is_null($currSMA100)) {
                        continue;
                    }

                    // BUY signal: SMA30 crosses above SMA100
                    if ($prevSMA30 < $prevSMA100 && $currSMA30 > $currSMA100) {
                        $buy_signals[] = $chart_labels[$i];
                    }

                    // SELL signal: SMA30 crosses below SMA100
                    if ($prevSMA30 > $prevSMA100 && $currSMA30 < $currSMA100) {
                        $sell_signals[] = $chart_labels[$i];
                    }
                }
            }
        }

        // Riwayat transaksi user
        $transactions = Auth::user()->transactions()->with('stock')->latest()->get();

        // Portofolio user
        $portfolio = Transaction::where('user_id', Auth::id())
            ->select('stock_id')
            ->selectRaw("SUM(CASE WHEN type = 'buy' THEN quantity ELSE -quantity END) as total")
            ->having('total', '>', 0)
            ->groupBy('stock_id')
            ->with('stock')
            ->get();

        return view('tradingsimulasi.index', compact(
            'stocks',
            'balance',
            'chart_labels',
            'chart_prices',
            'transactions',
            'portfolio',
            'buy_signals',
            'sell_signals'
        ));
    }

    public function buy(Request $request)
    {
        $request->validate([
            'stock_id' => 'required|exists:stocks,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $stock = Stock::findOrFail($request->stock_id);
        $total = $stock->price * $request->quantity;

        $user = Auth::user();

        if ($user->virtual_balance >= $total) {
            $user->decrement('virtual_balance', $total);

            Transaction::create([
                'user_id'  => $user->id,
                'stock_id' => $stock->id,
                'type'     => 'buy',
                'quantity' => $request->quantity,
                'price'    => $stock->price,
            ]);

            return back()->with('success', 'Berhasil membeli saham.');
        }

        return back()->with('error', 'Saldo tidak mencukupi.');
    }

    public function sell(Request $request)
    {
        $request->validate([
            'stock_id' => 'required|exists:stocks,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $user = Auth::user();
        $stock = Stock::findOrFail($request->stock_id);

        $owned = Transaction::where('user_id', $user->id)
            ->where('stock_id', $stock->id)
            ->selectRaw("SUM(CASE WHEN type = 'buy' THEN quantity ELSE -quantity END) as total")
            ->value('total');

        if ($owned >= $request->quantity) {
            $total = $stock->price * $request->quantity;
            $user->increment('virtual_balance', $total);

            Transaction::create([
                'user_id' => $user->id,
                'stock_id' => $stock->id,
                'type' => 'sell',
                'quantity' => $request->quantity,
                'price' => $stock->price,
            ]);

            return back()->with('success', 'Berhasil menjual saham.');
        }

        return back()->with('error', 'Jumlah saham yang dimiliki tidak mencukupi.');
    }

    public function getChartData($id)
    {
        $stock = Stock::findOrFail($id);

        $response = Http::get('https://api.twelvedata.com/time_series', [
            'symbol'     => $stock->symbol,
            'interval'   => '1day',
            'apikey'     => 'e6e50466705f4f9aa0ebee14db475bb3',
            'outputsize' => 150,
        ]);

        $data = $response->json();

        if (isset($data['values'])) {
            $labels = collect($data['values'])->pluck('datetime')->reverse()->toArray();
            $prices = collect($data['values'])->pluck('close')->reverse()->map(fn($v) => floatval($v))->toArray();

            return response()->json([
                'success' => true,
                'symbol' => $stock->symbol,
                'labels' => $labels,
                'prices' => $prices
            ]);
        }

        return response()->json(['success' => false]);
    }

    private function calculateSMA(array $prices, int $period)
    {
        $sma = [];
        for ($i = 0; $i < count($prices); $i++) {
            if ($i + 1 < $period) {
                $sma[$i] = null; // Tidak cukup data untuk SMA
                continue;
            }
            $slice = array_slice($prices, $i + 1 - $period, $period);
            $sma[$i] = array_sum($slice) / $period;
        }
        return $sma;
    }
}

