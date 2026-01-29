<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class StockController extends Controller
{
    public function form()
    {
        return view('airecommended.analyze');
    }

    public function analyze(Request $request)
    {
        $symbol = $request->input('symbol');

        // Mapping dari nama Laravel locale ke kode ISO
        $localeMap = [
            'indonesia' => 'id',
            'arabic' => 'ar',
            'danish' => 'da',
            'dutch' => 'nl',
            'german' => 'de',
            'italian' => 'it',
            'japanese' => 'ja',
            'polish' => 'pl',
            'portuguese' => 'pt',
            'french' => 'fr',
            'russian' => 'ru',
            'spanish' => 'es', // spelling fix
        ];

        // Ambil locale dari Laravel dan konversi ke kode ISO
        $locale = app()->getLocale();
        $acceptLanguage = $localeMap[$locale] ?? 'en';

        try {
            // 1. Kirim request ke FastAPI /analyze
            $response = Http::withHeaders([
                'Accept-Language' => $acceptLanguage
            ])->timeout(220)->post('http://127.0.0.1:8005/analyze', [
                'symbol' => $symbol
            ]);

            if ($response->failed()) {
                logger()->error('FastAPI /analyze failed', ['response' => $response->body()]);
                return back()->with('error', '❌ Gagal menghubungi backend analitik: ' . $response->body());
            }

            $data = $response->json();

            $result = $data['result'] ?? '✅ Berhasil, tapi tidak ada hasil.';
            $timestamp = $data['timestamp'] ?? 'Tidak ada timestamp';
            $is_halal = $data['is_halal'] ?? null;

            // 2. Panggil endpoint rating-chart
            $rating_consensus_graph_url = null;
            $ratingChartResponse = Http::withHeaders([
                'Accept-Language' => $acceptLanguage
            ])->timeout(30)->get('http://127.0.0.1:8005/rating-chart', [
                'symbol' => $symbol
            ]);

            if ($ratingChartResponse->ok()) {
                $chartData = $ratingChartResponse->json();
                $rating_consensus_graph_url = $chartData['chart_url'] ?? null;
            } else {
                logger()->warning('FastAPI /rating-chart failed', ['response' => $ratingChartResponse->body()]);
            }

            // 3. Tampilkan ke Blade
            return view('airecommended.analyze', [
                'symbol' => $symbol,
                'result' => $result,
                'timestamp' => $timestamp,
                'is_halal' => $is_halal,
                'rating_consensus_graph_url' => $rating_consensus_graph_url,
                'lang' => $locale, // Untuk ditampilkan di Blade
            ]);

        } catch (\Exception $e) {
            logger()->error('Exception in StockController', ['exception' => $e]);
            return back()->with('error', '❌ Error: ' . $e->getMessage());
        }
    }
}
