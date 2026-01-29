<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FullAiAnalysController extends Controller
{
    public function index()
    {
        return $this->form();
    }

    public function form()
    {
        return view('fullanalyze.index', [
            'symbol' => null,
            'result' => null,
            'resultData' => null,
            'timestamp' => null,
            'is_halal' => null,
            'rating_consensus_graph_url' => null,
            'sentiment' => null,
            'lang' => app()->getLocale(),
            'error' => null,
        ]);
    }

    public function analyze(Request $request)
    {
        $request->validate([
            'symbol' => 'required|string',
            'intervals' => 'nullable|array',
        ]);

        $symbol = $request->input('symbol');
        $intervalInput = (array) $request->input('intervals', []);

        // Mapping locale Laravel → ISO
        $localeMap = [
            'indonesia' => 'id', 'arabic' => 'ar', 'danish' => 'da',
            'dutch' => 'nl', 'german' => 'de', 'italian' => 'it',
            'japanese' => 'ja', 'polish' => 'pl', 'portuguese' => 'pt',
            'french' => 'fr', 'russian' => 'ru', 'spanish' => 'es',
        ];
        $locale = app()->getLocale();
        $acceptLanguage = $localeMap[$locale] ?? 'en';

        // Interval mapping
        $intervalMap = [
            '15min' => '15min',
            '30min' => '30min',
            '1h' => '60min',
            '1d' => 'daily',
        ];
        $formattedIntervals = [];
        foreach ($intervalInput as $value) {
            if (isset($intervalMap[$value])) {
                $formattedIntervals[$value] = $intervalMap[$value];
            }
        }

        try {
            $fastApiBase = env('FASTAPI_URL2', 'http://127.0.0.1:8006');

            // 1️⃣ FastAPI Analyze
            $response = Http::withHeaders(['Accept-Language' => $acceptLanguage])
                ->timeout(220)
                ->post("{$fastApiBase}/analyze", [
                    'symbol' => $symbol,
                    'intervals' => $formattedIntervals
                ]);

            if ($response->failed()) {
                Log::error('FastAPI /analyze failed', ['response' => $response->body()]);
                return $this->renderWithError($symbol, $locale, '❌ Gagal menghubungi backend analitik: ' . $response->body());
            }

            $data = $response->json() ?? [];

            // Analisis utama
            $resultData = $data['result'] ?? [];
            $result = $resultData['gpt_analysis'] ?? '✅ Berhasil, tapi analisis GPT tidak tersedia.';
            $timestamp = $data['timestamp'] ?? 'Tidak ada timestamp';
            $is_halal = $data['is_halal'] ?? null;

            // 2️⃣ Grafik rating
            $rating_consensus_graph_url = null;
            $ratingChartResponse = Http::withHeaders(['Accept-Language' => $acceptLanguage])
                ->timeout(30)
                ->get("{$fastApiBase}/rating-chart", [
                    'symbol' => $symbol,
                    'lang' => $acceptLanguage
                ]);
            if ($ratingChartResponse->ok()) {
                $chartData = $ratingChartResponse->json();
                $rating_consensus_graph_url = $chartData['chart_url'] ?? null;
            }

            // 3️⃣ Sentiment News (Alpha Vantage)
            $sentiment = null;
            $apikey = 'F8A2XKW6MPZ3239Z';
            $ticker = preg_replace('/^[A-Z]+:/', '', $symbol); 
            $newsUrl = "https://www.alphavantage.co/query?function=NEWS_SENTIMENT&tickers={$ticker}&limit=10&sort=LATEST&apikey={$apikey}";

            try {
                $newsResponse = Http::timeout(30)->get($newsUrl);
                if ($newsResponse->ok()) {
                    $sentiment = $newsResponse->json();
                }
            } catch (\Exception $e) {
                Log::error('Exception fetching news', ['exception' => $e]);
            }

            // 4️⃣ Render view sukses
            return view('fullanalyze.index', [
                'symbol' => $symbol,
                'result' => $result,
                'resultData' => $resultData,
                'timestamp' => $timestamp,
                'is_halal' => $is_halal,
                'rating_consensus_graph_url' => $rating_consensus_graph_url,
                'sentiment' => $sentiment,
                'lang' => $locale,
                'error' => null,
            ]);

        } catch (\Exception $e) {
            Log::error('Exception in FullAiAnalysController', ['exception' => $e]);
            return $this->renderWithError($symbol ?? null, $locale, '❌ Error: ' . $e->getMessage());
        }
    }

    private function renderWithError($symbol, $locale, $errorMsg)
    {
        return view('fullanalyze.index', [
            'symbol' => $symbol,
            'result' => null,
            'resultData' => null,
            'timestamp' => null,
            'is_halal' => null,
            'rating_consensus_graph_url' => null,
            'sentiment' => null,
            'lang' => $locale,
            'error' => $errorMsg,
        ]);
    }
}
