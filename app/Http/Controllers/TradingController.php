<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MdSymbol;
use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class TradingController extends Controller
{
    protected $alphaVantageKey;
    protected $alphaVantageBase;

    public function __construct()
    {
        $this->alphaVantageKey = config('services.alphavantage.key', env('ALPHAVANTAGE_API_KEY', 'F8A2XKW6MPZ3239Z'));
        $this->alphaVantageBase = config('services.alphavantage.base_url', 'https://www.alphavantage.co/query');

        if (app()->environment('local')) {
            Log::debug('🔑 Alpha Vantage Config Loaded', [
                'base_url' => $this->alphaVantageBase,
                'key_length' => strlen($this->alphaVantageKey)
            ]);
        }
    }

    public function index()
    {
        try {
            // Ambil stocks aktif dengan cache
            $stocks = cache()->remember('active_stocks', 300, function () {
                return MdSymbol::active()
                    ->where('asset_type', 'Stock')
                    ->orderBy('symbol')
                    ->get();
            });

            $balance = Auth::user()->virtual_balance;

            $chart_labels = [];
            $chart_prices = [];
            $buy_signals = [];
            $sell_signals = [];
            $selected_symbol = null;

            if ($stocks->count() > 0) {
                $selected_symbol = $stocks[0]->symbol;

                Log::info('📈 Fetching stock data for chart', ['symbol' => $selected_symbol]);

                $cacheKey = "stock_data_{$selected_symbol}_line";
                $priceData = cache()->remember($cacheKey, 300, function () use ($selected_symbol) {
                    return $this->fetchAlphaVantageData($selected_symbol, 'TIME_SERIES_DAILY', 'line');
                });

                if ($priceData['success']) {
                    $chart_labels = $priceData['labels'];
                    $chart_prices = $priceData['prices'];

                    if (count($chart_prices) >= 100) {
                        $technicalData = $this->calculateTechnicalIndicators($chart_prices, $chart_labels);
                        $buy_signals = $technicalData['buy_signals'];
                        $sell_signals = $technicalData['sell_signals'];
                    } else {
                        Log::warning('⚠️ Insufficient data for technical analysis', [
                            'symbol' => $selected_symbol,
                            'data_points' => count($chart_prices)
                        ]);
                    }
                } else {
                    Log::error('❌ Failed to fetch stock data', [
                        'symbol' => $selected_symbol,
                        'error' => $priceData['error'] ?? 'Unknown error'
                    ]);
                }
            }

            // Riwayat transaksi terakhir 10
            $transactions = Auth::user()->transactions()
                ->with('stock')
                ->latest()
                ->take(10)
                ->get()
                ->filter(fn($trx) => $trx->stock !== null) // Filter stock null
                ->map(function ($trx) {
                    if ($trx->type === 'sell') {
                        $totalBuy = Transaction::where('user_id', $trx->user_id)
                            ->where('stock_id', $trx->stock_id)
                            ->where('type', 'buy')
                            ->sum(DB::raw('price * quantity'));

                        $totalSell = Transaction::where('user_id', $trx->user_id)
                            ->where('stock_id', $trx->stock_id)
                            ->where('type', 'sell')
                            ->sum(DB::raw('price * quantity'));

                        $trx->profit_loss = $totalSell - $totalBuy;
                    } else {
                        $trx->profit_loss = null;
                    }
                    return $trx;
                });

            // Portfolio
            $portfolio = Transaction::where('user_id', Auth::id())
                ->select('stock_id')
                ->selectRaw("
                    SUM(CASE WHEN type = 'buy' THEN quantity ELSE -quantity END) as total_quantity,
                    SUM(CASE WHEN type = 'buy' THEN quantity * price ELSE -quantity * price END) as total_investment
                ")
                ->having('total_quantity', '>', 0)
                ->groupBy('stock_id')
                ->with('stock')
                ->get()
                ->filter(fn($item) => $item->stock !== null) // Filter stock null
                ->map(function ($item) {
                    $average_price = $item->total_quantity > 0
                        ? $item->total_investment / $item->total_quantity
                        : 0;

                    $item->current_price = $average_price;
                    $item->current_value = $item->total_quantity * $average_price;
                    $item->profit_loss = $item->current_value - $item->total_investment;

                    return $item;
                });

            return view('tradingsimulasi.index', compact(
                'stocks',
                'balance',
                'chart_labels',
                'chart_prices',
                'transactions',
                'portfolio',
                'buy_signals',
                'sell_signals',
                'selected_symbol'
            ));

        } catch (\Exception $e) {
            Log::error('💥 TradingController Index Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return view('tradingsimulasi.index', [
                'stocks' => collect(),
                'balance' => Auth::user()->virtual_balance,
                'chart_labels' => [],
                'chart_prices' => [],
                'transactions' => collect(),
                'portfolio' => collect(),
                'buy_signals' => [],
                'sell_signals' => [],
                'selected_symbol' => null
            ]);
        }
    }

    public function getChartData($id)
    {
        try {
            $stock = MdSymbol::findOrFail($id);
            $type = request()->query('type', 'candlestick'); // Default ke candlestick
            $range = request()->query('range', '1H'); // 1H, 1D, 1W, 1M

            Log::info('📊 Fetching chart data', [
                'symbol' => $stock->symbol,
                'type' => $type,
                'range' => $range
            ]);

            // Cache key berdasarkan tipe chart dan range
            $cacheKey = "chart_data_{$stock->symbol}_{$type}_{$range}";
            $cacheTime = 300; // 5 minutes
            
            // Untuk data intraday, cache lebih singkat
            if ($range === '1H' || $range === '1D') {
                $cacheTime = 60; // 1 minute untuk data real-time
            }

            $priceData = cache()->remember($cacheKey, $cacheTime, function () use ($stock, $type, $range) {
                // Tentukan function berdasarkan range
                $function = $this->getFunctionFromRange($range);
                $interval = $this->getIntervalFromRange($range);
                
                return $this->fetchAlphaVantageData($stock->symbol, $function, $interval, $type);
            });

            if ($priceData['success']) {
                // Format response berdasarkan tipe chart
                if ($type === 'candlestick') {
                    // Format data untuk candlestick chart
                    $ohlcFormatted = $this->formatOHLCDataForChart(
                        $priceData['ohlc'] ?? [],
                        $priceData['labels'] ?? [],
                        $range
                    );

                    return response()->json([
                        'success' => true,
                        'symbol' => $stock->symbol,
                        'labels' => $priceData['labels'],
                        'prices' => $priceData['prices'],
                        'ohlc' => $ohlcFormatted,
                        'type' => 'candlestick'
                    ]);
                } else {
                    // Format data untuk line chart
                    return response()->json([
                        'success' => true,
                        'symbol' => $stock->symbol,
                        'labels' => $priceData['labels'],
                        'prices' => $priceData['prices'],
                        'type' => 'line'
                    ]);
                }
            }

            return response()->json([
                'success' => false,
                'error' => $priceData['error'] ?? 'Failed to fetch data'
            ], 500);

        } catch (\Exception $e) {
            Log::error('💥 Chart Data Error', [
                'stock_id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Service unavailable'
            ], 500);
        }
    }

    /**
     * Tentukan function AlphaVantage berdasarkan range
     */
    private function getFunctionFromRange($range)
    {
        switch ($range) {
            case '1H':
            case '1D':
                return 'TIME_SERIES_INTRADAY';
            case '1W':
                return 'TIME_SERIES_DAILY';
            case '1M':
                return 'TIME_SERIES_WEEKLY';
            default:
                return 'TIME_SERIES_DAILY';
        }
    }

    /**
     * Tentukan interval berdasarkan range
     */
    private function getIntervalFromRange($range)
    {
        switch ($range) {
            case '1H':
                return '5min'; // 5 menit interval untuk 1 jam chart
            case '1D':
                return '60min'; // 60 menit interval untuk daily chart
            case '1W':
                return 'daily'; // Daily untuk weekly
            case '1M':
                return 'weekly'; // Weekly untuk monthly
            default:
                return '60min';
        }
    }

    /**
     * Format data OHLC untuk chart candlestick
     */
    private function formatOHLCDataForChart($ohlcData, $labels, $range)
    {
        $formatted = [];
        
        // Batasi jumlah data berdasarkan range
        $limit = 100;
        switch ($range) {
            case '1H': $limit = 12; break;  // 12 data points untuk 1 jam (5 menit per data)
            case '1D': $limit = 24; break;  // 24 data points untuk 1 hari (1 jam per data)
            case '1W': $limit = 7; break;   // 7 data points untuk 1 minggu
            case '1M': $limit = 30; break;  // 30 data points untuk 1 bulan
        }
        
        // Jika data OHLC sudah ada dari API
        if (!empty($ohlcData) && is_array($ohlcData)) {
            // Ambil data terakhir sesuai limit
            $limitedOhlc = array_slice($ohlcData, -$limit);
            
            foreach ($limitedOhlc as $index => $ohlc) {
                if (isset($ohlc['open']) && isset($ohlc['high']) && isset($ohlc['low']) && isset($ohlc['close'])) {
                    // Format timestamp berdasarkan range
                    $timestamp = $this->formatTimestamp($labels[$index] ?? null, $range, $index);
                    
                    $formatted[] = [
                        'x' => $timestamp,
                        'o' => floatval($ohlc['open']),
                        'h' => floatval($ohlc['high']),
                        'l' => floatval($ohlc['low']),
                        'c' => floatval($ohlc['close'])
                    ];
                }
            }
        }
        
        // Jika tidak ada data OHLC, buat dari prices
        if (empty($formatted) && !empty($labels)) {
            $limitedLabels = array_slice($labels, -$limit);
            
            foreach ($limitedLabels as $index => $label) {
                $timestamp = $this->formatTimestamp($label, $range, $index);
                
                // Generate dummy OHLC data
                $basePrice = 100 + (sin($index) * 10); // Harga dasar dengan variasi
                $formatted[] = [
                    'x' => $timestamp,
                    'o' => $basePrice * 0.99,
                    'h' => $basePrice * 1.02,
                    'l' => $basePrice * 0.98,
                    'c' => $basePrice
                ];
            }
        }
        
        return $formatted;
    }

    /**
     * Format timestamp berdasarkan range
     */
    private function formatTimestamp($label, $range, $index)
    {
        if ($label) {
            try {
                return Carbon::parse($label)->toDateTimeString();
            } catch (\Exception $e) {
                // Jika parsing gagal
            }
        }
        
        // Default timestamp berdasarkan range dan index
        $now = Carbon::now();
        switch ($range) {
            case '1H':
                return $now->subMinutes(($limit - $index) * 5)->toDateTimeString();
            case '1D':
                return $now->subHours(($limit - $index))->toDateTimeString();
            case '1W':
                return $now->subDays(($limit - $index))->toDateTimeString();
            case '1M':
                return $now->subWeeks(($limit - $index))->toDateTimeString();
            default:
                return $now->subMinutes($index)->toDateTimeString();
        }
    }

    /**
     * Fetch data dari Alpha Vantage dengan dukungan OHLC
     */
    private function fetchAlphaVantageData(string $symbol, string $function, string $interval = null, string $chartType = 'line'): array
    {
        try {
            if (empty($this->alphaVantageKey) || $this->alphaVantageKey === 'YOUR_API_KEY') {
                Log::warning('API Key not configured, using dummy data');
                return $this->generateDummyData($symbol, $function, $interval, $chartType);
            }

            Log::debug('📡 Sending request to Alpha Vantage', [
                'symbol' => $symbol,
                'function' => $function,
                'interval' => $interval,
                'chart_type' => $chartType
            ]);

            // Parameter berdasarkan function
            $params = [
                'function' => $function,
                'symbol'   => $symbol,
                'apikey'   => $this->alphaVantageKey
            ];

            // Tambah parameter untuk intraday jika diperlukan
            if ($function === 'TIME_SERIES_INTRADAY' && $interval) {
                $params['interval'] = $interval;
                $params['outputsize'] = 'compact'; // 100 data points
            } elseif ($function === 'TIME_SERIES_DAILY') {
                $params['outputsize'] = 'compact';
            }

            $response = Http::timeout(15)
                ->retry(2, 100)
                ->get($this->alphaVantageBase, $params);

            if ($response->failed()) {
                Log::error('HTTP request failed', ['status' => $response->status()]);
                return $this->generateDummyData($symbol, $function, $interval, $chartType);
            }

            $data = $response->json();

            // Handle error responses
            if (isset($data['Error Message'])) {
                Log::error('Alpha Vantage API Error', ['message' => $data['Error Message']]);
                return $this->generateDummyData($symbol, $function, $interval, $chartType);
            }

            if (isset($data['Information'])) {
                Log::warning('⚠️ Alpha Vantage Information', ['info' => $data['Information']]);
            }

            if (isset($data['Note'])) {
                Log::warning('⚠️ Alpha Vantage Rate Limit Note', ['note' => $data['Note']]);
            }

            // Proses data berdasarkan function
            return $this->processAlphaVantageData($data, $function, $interval, $chartType);

        } catch (\Exception $e) {
            Log::error('❌ Alpha Vantage API Error', [
                'symbol' => $symbol,
                'function' => $function,
                'error' => $e->getMessage()
            ]);

            return $this->generateDummyData($symbol, $function, $interval, $chartType);
        }
    }

    /**
     * Process data dari Alpha Vantage
     */
    private function processAlphaVantageData($data, $function, $interval, $chartType)
    {
        $labels = [];
        $prices = [];
        $ohlc = [];

        // Tentukan key time series
        $timeSeriesKey = $this->getTimeSeriesKey($function, $interval);
        
        if (!isset($data[$timeSeriesKey])) {
            Log::error("Time series key not found: {$timeSeriesKey}");
            return $this->generateDummyData('', $function, $interval, $chartType);
        }

        $series = $data[$timeSeriesKey];
        
        // Konversi ke array dan urutkan berdasarkan timestamp
        $seriesArray = [];
        foreach ($series as $timestamp => $values) {
            $seriesArray[$timestamp] = $values;
        }
        ksort($seriesArray); // Urutkan dari terlama ke terbaru
        
        // Batasi jumlah data
        $limit = 100;
        $seriesArray = array_slice($seriesArray, -$limit, $limit, true);

        foreach ($seriesArray as $timestamp => $values) {
            $labels[] = $timestamp;
            
            // Ambil harga close untuk line chart
            $close = floatval($values['4. close'] ?? $values['5. adjusted close'] ?? 0);
            $prices[] = $close;
            
            // Ambil data OHLC untuk candlestick
            $ohlc[] = [
                'open'  => floatval($values['1. open'] ?? $close),
                'high'  => floatval($values['2. high'] ?? $close),
                'low'   => floatval($values['3. low'] ?? $close),
                'close' => $close,
                'volume' => floatval($values['5. volume'] ?? $values['6. volume'] ?? 0)
            ];
        }

        Log::info('✅ Successfully processed stock data', [
            'function' => $function,
            'data_points' => count($labels),
            'has_ohlc' => !empty($ohlc)
        ]);

        return [
            'success' => true,
            'labels' => $labels,
            'prices' => $prices,
            'ohlc' => $ohlc
        ];
    }

    /**
     * Get time series key berdasarkan function
     */
    private function getTimeSeriesKey($function, $interval)
    {
        switch ($function) {
            case 'TIME_SERIES_INTRADAY':
                return "Time Series ({$interval})";
            case 'TIME_SERIES_DAILY':
                return 'Time Series (Daily)';
            case 'TIME_SERIES_DAILY_ADJUSTED':
                return 'Time Series (Daily)';
            case 'TIME_SERIES_WEEKLY':
                return 'Weekly Time Series';
            case 'TIME_SERIES_WEEKLY_ADJUSTED':
                return 'Weekly Adjusted Time Series';
            case 'TIME_SERIES_MONTHLY':
                return 'Monthly Time Series';
            case 'TIME_SERIES_MONTHLY_ADJUSTED':
                return 'Monthly Adjusted Time Series';
            case 'GLOBAL_QUOTE':
                return 'Global Quote';
            default:
                return 'Time Series (Daily)';
        }
    }

    /**
     * Generate dummy data untuk development
     */
    private function generateDummyData(string $symbol, string $function, string $interval = null, string $chartType): array
    {
        Log::warning('🔄 Using dummy data for development', [
            'symbol' => $symbol,
            'function' => $function
        ]);
        
        $labels = [];
        $prices = [];
        $ohlc = [];
        
        $basePrice = 100;
        $dataPoints = 100;
        
        // Tentukan jumlah data points berdasarkan range
        if ($interval === '5min') $dataPoints = 12; // 1 jam
        if ($interval === '60min') $dataPoints = 24; // 1 hari
        
        for ($i = 0; $i < $dataPoints; $i++) {
            // Generate timestamp
            $timestamp = Carbon::now()->subMinutes($i * 5)->toDateTimeString();
            if ($interval === '60min') {
                $timestamp = Carbon::now()->subHours($i)->toDateTimeString();
            } elseif ($function === 'TIME_SERIES_DAILY') {
                $timestamp = Carbon::now()->subDays($i)->toDateString();
            } elseif ($function === 'TIME_SERIES_WEEKLY') {
                $timestamp = Carbon::now()->subWeeks($i)->toDateString();
            }
            
            $labels[] = $timestamp;
            
            // Generate random price movement
            $change = (rand(-500, 500) / 10000) * $basePrice;
            $price = $basePrice + $change;
            $basePrice = $price;
            $prices[] = $price;
            
            // Generate OHLC data
            $open = $price * (1 - rand(1, 3) / 100);
            $high = max($open, $price) * (1 + rand(1, 5) / 100);
            $low = min($open, $price) * (1 - rand(1, 5) / 100);
            $close = $price;
            
            $ohlc[] = [
                'open' => $open,
                'high' => $high,
                'low' => $low,
                'close' => $close,
                'volume' => rand(1000, 100000)
            ];
        }
        
        // Balik urutan agar dari terlama ke terbaru
        $labels = array_reverse($labels);
        $prices = array_reverse($prices);
        $ohlc = array_reverse($ohlc);
        
        return [
            'success' => true,
            'labels' => $labels,
            'prices' => $prices,
            'ohlc' => $ohlc
        ];
    }

    /**
     * METHOD BUY: Execute buy order
     */
    public function buy(Request $request)
    {
        DB::beginTransaction();
        
        try {
            $validator = Validator::make($request->all(), [
                'stock_id' => 'required|exists:md_symbols,id',
                'quantity' => 'required|integer|min:1|max:10000',
                'price' => 'required|numeric|min:0.01'
            ]);

            if ($validator->fails()) {
                return redirect()->route('tradingsimulasi.index')
                    ->withErrors($validator)
                    ->withInput()
                    ->with('error', 'Validasi gagal: ' . $validator->errors()->first());
            }

            $user = Auth::user();
            $stock = MdSymbol::findOrFail($request->stock_id);
            $quantity = $request->quantity;
            $price = $request->price;
            $total_cost = $quantity * $price;

            // CHECK BALANCE SUFFICIENCY
            if ($user->virtual_balance < $total_cost) {
                DB::rollBack();
                return redirect()->route('tradingsimulasi.index')
                    ->with('error', 'Saldo tidak cukup! Diperlukan: $' . number_format($total_cost, 2) . 
                          ', Tersedia: $' . number_format($user->virtual_balance, 2))
                    ->withInput();
            }

            // CREATE TRANSACTION
            $transaction = new Transaction();
            $transaction->user_id = $user->id;
            $transaction->stock_id = $stock->id;
            $transaction->type = 'buy';
            $transaction->quantity = $quantity;
            $transaction->price = $price;
            $transaction->total_amount = $total_cost;
            $transaction->save();

            // UPDATE USER BALANCE
            $user->virtual_balance -= $total_cost;
            $user->save();

            DB::commit();

            Log::info('✅ Buy order executed', [
                'user_id' => $user->id,
                'symbol' => $stock->symbol,
                'quantity' => $quantity,
                'price' => $price,
                'total_cost' => $total_cost
            ]);

            return redirect()->route('tradingsimulasi.index')
                ->with('success', "Successfully purchased {$quantity} shares {$stock->symbol} with the price $" . number_format($price, 2) . " per share")
                ->with('new_balance', $user->virtual_balance);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('💥 Buy Order Error', [
                'user_id' => Auth::id(),
                'stock_id' => $request->stock_id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->route('tradingsimulasi.index')
                ->with('error', 'Gagal melakukan pembelian: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * METHOD SELL: Execute sell order
     */
    public function sell(Request $request)
    {
        DB::beginTransaction();
        
        try {
            $validator = Validator::make($request->all(), [
                'stock_id' => 'required|exists:md_symbols,id',
                'quantity' => 'required|integer|min:1|max:10000',
                'price' => 'required|numeric|min:0.01'
            ]);

            if ($validator->fails()) {
                return redirect()->route('tradingsimulasi.index')
                    ->withErrors($validator)
                    ->withInput()
                    ->with('error', 'Validasi gagal: ' . $validator->errors()->first());
            }

            $user = Auth::user();
            $stock = MdSymbol::findOrFail($request->stock_id);
            $quantity = $request->quantity;
            $price = $request->price;
            $total_revenue = $quantity * $price;

            // CHECK PORTFOLIO QUANTITY
            $portfolioQuantity = Transaction::where('user_id', $user->id)
                ->where('stock_id', $stock->id)
                ->selectRaw("
                    SUM(CASE WHEN type = 'buy' THEN quantity ELSE -quantity END) as total_quantity
                ")
                ->value('total_quantity') ?? 0;

            if ($portfolioQuantity < $quantity) {
                DB::rollBack();
                return redirect()->route('tradingsimulasi.index')
                ->with('error', "Not enough shares! You have only {$portfolioQuantity} shares, while trying to sell {$quantity}")
                    ->withInput();
            }

            // CREATE TRANSACTION
            $transaction = new Transaction();
            $transaction->user_id = $user->id;
            $transaction->stock_id = $stock->id;
            $transaction->type = 'sell';
            $transaction->quantity = $quantity;
            $transaction->price = $price;
            $transaction->total_amount = $total_revenue;
            $transaction->save();

            // UPDATE USER BALANCE
            $user->virtual_balance += $total_revenue;
            $user->save();

            DB::commit();

            Log::info('✅ Sell order executed', [
                'user_id' => $user->id,
                'symbol' => $stock->symbol,
                'quantity' => $quantity,
                'price' => $price,
                'total_revenue' => $total_revenue
            ]);

            return redirect()->route('tradingsimulasi.index')
                ->with('success', "Successfully sold {$quantity} shares {$stock->symbol} with the price of $" . number_format($price, 2) . " each")
                ->with('new_balance', $user->virtual_balance);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('💥 Sell Order Error', [
                'user_id' => Auth::id(),
                'stock_id' => $request->stock_id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->route('tradingsimulasi.index')
                ->with('error', 'Gagal melakukan penjualan: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * METHOD: Get current stock price
     */
    public function getCurrentPrice($id)
    {
        try {
            $stock = MdSymbol::findOrFail($id);
            
            // Coba ambil dari cache dulu
            $cacheKey = "current_price_{$stock->symbol}";
            $currentPrice = cache()->remember($cacheKey, 60, function () use ($stock) {
                $priceData = $this->fetchAlphaVantageData($stock->symbol, 'GLOBAL_QUOTE', null, 'line');
                
                if ($priceData['success'] && !empty($priceData['prices'])) {
                    return end($priceData['prices']);
                }
                
                return null;
            });
            
            if ($currentPrice !== null) {
                return response()->json([
                    'success' => true,
                    'symbol' => $stock->symbol,
                    'price' => $currentPrice,
                    'formatted_price' => 'US ' . number_format($currentPrice, 2, ',', '.') 
                ]);
            }

            return response()->json([
                'success' => false,
                'error' => 'Unable to fetch current price'
            ], 500);

        } catch (\Exception $e) {
            Log::error('💥 Current Price Error', [
                'stock_id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Service unavailable'
            ], 500);
        }
    }

    /**
     * METHOD: Get portfolio summary
     */
    public function getPortfolioSummary()
    {
        try {
            $user = Auth::user();
            
            $portfolio = Transaction::where('user_id', Auth::id())
                ->select('stock_id')
                ->selectRaw("
                    SUM(CASE WHEN type = 'buy' THEN quantity ELSE -quantity END) as total_quantity,
                    SUM(CASE WHEN type = 'buy' THEN quantity * price ELSE -quantity * price END) as total_investment
                ")
                ->having('total_quantity', '>', 0)
                ->groupBy('stock_id')
                ->with('stock')
                ->get()
                ->map(function ($item) {
                    $average_price = $item->total_quantity > 0 
                        ? $item->total_investment / $item->total_quantity 
                        : 0;
                    
                    $item->current_price = $average_price;
                    $item->current_value = $item->total_quantity * $average_price;
                    $item->profit_loss = $item->current_value - $item->total_investment;
                    
                    return $item;
                });

            $total_investment = $portfolio->sum('total_investment');
            $total_current_value = $portfolio->sum('current_value');
            $total_profit_loss = $portfolio->sum('profit_loss');
            $total_profit_loss_percentage = $total_investment > 0 ? 
                ($total_profit_loss / $total_investment) * 100 : 0;

            return response()->json([
                'success' => true,
                'portfolio' => $portfolio,
                'summary' => [
                    'total_investment' => $total_investment,
                    'total_current_value' => $total_current_value,
                    'total_profit_loss' => $total_profit_loss,
                    'total_profit_loss_percentage' => $total_profit_loss_percentage,
                    'cash_balance' => $user->virtual_balance,
                    'total_assets' => $total_current_value + $user->virtual_balance
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('💥 Portfolio Summary Error', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to fetch portfolio summary'
            ], 500);
        }
    }

    /**
     * Calculate technical indicators
     */
    private function calculateTechnicalIndicators(array $prices, array $labels): array
    {
        $sma30 = $this->calculateSMA($prices, 30);
        $sma100 = $this->calculateSMA($prices, 100);

        $buy_signals = [];
        $sell_signals = [];

        $startIndex = 100;

        for ($i = $startIndex; $i < count($prices); $i++) {
            $prevSMA30 = $sma30[$i - 1] ?? null;
            $prevSMA100 = $sma100[$i - 1] ?? null;
            $currSMA30 = $sma30[$i] ?? null;
            $currSMA100 = $sma100[$i] ?? null;

            if (!$prevSMA30 || !$prevSMA100 || !$currSMA30 || !$currSMA100) {
                continue;
            }

            // BUY SIGNAL: SMA30 crosses above SMA100
            if ($prevSMA30 <= $prevSMA100 && $currSMA30 > $currSMA100) {
                $buy_signals[] = [
                    'date' => $labels[$i],
                    'price' => $prices[$i],
                    'sma30' => $currSMA30,
                    'sma100' => $currSMA100
                ];
            }

            // SELL SIGNAL: SMA30 crosses below SMA100
            if ($prevSMA30 >= $prevSMA100 && $currSMA30 < $currSMA100) {
                $sell_signals[] = [
                    'date' => $labels[$i],
                    'price' => $prices[$i],
                    'sma30' => $currSMA30,
                    'sma100' => $currSMA100
                ];
            }
        }

        Log::debug('📈 Technical Analysis Complete', [
            'buy_signals' => count($buy_signals),
            'sell_signals' => count($sell_signals),
            'total_data_points' => count($prices)
        ]);

        return [
            'buy_signals' => $buy_signals,
            'sell_signals' => $sell_signals
        ];
    }

    /**
     * Calculate SMA
     */
    private function calculateSMA(array $prices, int $period): array
    {
        $sma = [];
        $count = count($prices);

        for ($i = 0; $i < $count; $i++) {
            if ($i < $period - 1) {
                $sma[$i] = null;
                continue;
            }

            $slice = array_slice($prices, $i - $period + 1, $period);
            $sma[$i] = array_sum($slice) / $period;
        }

        return $sma;
    }

    /**
     * METHOD: Reset virtual portfolio
     */
    public function resetPortfolio()
    {
        try {
            $user = Auth::user();
            
            DB::transaction(function () use ($user) {
                // Delete all transactions
                Transaction::where('user_id', $user->id)->delete();
                
                // Reset balance to default
                $user->virtual_balance = 100000; // $100,000 default
                $user->save();
            });

            Log::info('🔄 Portfolio reset', ['user_id' => $user->id]);

            return response()->json([
                'success' => true,
                'message' => 'Portfolio reset successfully',
                'new_balance' => $user->virtual_balance
            ]);

        } catch (\Exception $e) {
            Log::error('💥 Portfolio Reset Error', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to reset portfolio'
            ], 500);
        }
    }
}