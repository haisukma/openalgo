<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Interfaces\AiStockServiceInterface;

class AiStockController extends Controller
{
    public function __construct(private readonly AiStockServiceInterface $aiStockService) {}

    public function djia()
    {
        $data = $this->aiStockService->getDjia();

        if (isset($data['error'])) {
            return response()->json($data, 500);
        }

        return response()->json($data, 200);
    }

    public function chart($symbol)
    {
        $image = $this->aiStockService->getChart($symbol);

        if (is_array($image) || empty($image)) {
            \Log::error("Chart fetch failed for $symbol");
            $placeholder = file_get_contents(public_path('images/placeholder.png'));
            return response($placeholder, 200)
                ->header('Content-Type', 'image/png');
        }

        return response($image, 200)
            ->header('Content-Type', 'image/png');
    }

    public function search(Request $request)
    {
        $query = $request->query('q', '');
        
        $data = $this->aiStockService->searchStocks($query);

        if (isset($data['error'])) {
            return response()->json($data, 500);
        }

        return response()->json($data, 200);
    }

    /**
     * ✅ CHAT ENDPOINT - VERSI DIPERBAIKI DENGAN DEBUG
     */
    public function chat(Request $request)
    {
        \Log::info('=== CHAT CONTROLLER STARTED ===');
        
        $question = $request->input('question', '');
        $symbols = $request->input('symbols', '');
        
        \Log::debug('Request parameters:', [
            'question' => $question,
            'symbols' => $symbols,
            'all_input' => $request->all()
        ]);

        // ✅ DETEKSI BAHASA YANG DISEDERHANAKAN
        $language = $this->detectLanguageSimple($question);
        
        \Log::debug('Detected language:', ['language' => $language]);

        try {
            $data = $this->aiStockService->chat($question, $symbols, $language);
            
            \Log::debug('Service response:', $data);

            if (isset($data['error'])) {
                \Log::error('FastAPI Error in controller: ' . json_encode($data));
                return response()->json([
                    'success' => false,
                    'error' => $data['error'],
                    'status' => $data['status'] ?? 500
                ], 500);
            }

            // ✅ PASTIKAN STRUCTURE RESPONS KONSISTEN
            return response()->json([
                'success' => true,
                'answer' => $data['answer'] ?? 'No answer received',
                'mode' => $data['mode'] ?? null,
                'warning' => $data['warning'] ?? null,
                'intents' => $data['intents'] ?? null,
                'symbols' => $data['symbols'] ?? null
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Controller Exception: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'error' => 'Internal server error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * ✅ ENDPOINT BARU: Analisis symbols tanpa question
     */
    public function analyzeSymbols(Request $request)
    {
        $symbols = $request->input('symbols', '');
        $language = $request->input('language', 'en');

        if (empty($symbols)) {
            return response()->json([
                'success' => false,
                'error' => 'Symbols tidak boleh kosong. Berikan simbol saham untuk dianalisis.',
                'status' => 400
            ], 400);
        }

        $data = $this->aiStockService->analyzeSymbols($symbols, $language);

        if (isset($data['error'])) {
            \Log::error('FastAPI Analyze Symbols Error: ' . json_encode($data));
            return response()->json([
                'success' => false,
                'error' => $data['error']
            ], 500);
        }

        return response()->json([
            'success' => true,
            'analysis' => $data['analysis'] ?? null,
            'symbols' => $data['symbols'] ?? null
        ], 200);
    }

    /**
     * ✅ DETEKSI BAHASA YANG DISEDERHANAKAN - LEBIH CEPAT & RELIABLE
     */
    private function detectLanguageSimple(string $text): string
    {
        if (empty(trim($text))) {
            return 'en'; // default English
        }

        $textLower = strtolower($text);

        // ✅ DETEKSI CEPAT BERDASARKAN KARAKTER UNICODE
        if (preg_match('/[\x{3040}-\x{309F}\x{30A0}-\x{30FF}\x{4E00}-\x{9FAF}]/u', $text)) {
            return 'ja'; // Japanese
        }
        if (preg_match('/[\x{4E00}-\x{9FFF}]/u', $text)) {
            return 'zh'; // Chinese
        }
        if (preg_match('/[\x{AC00}-\x{D7AF}]/u', $text)) {
            return 'ko'; // Korean
        }
        if (preg_match('/[\x{0400}-\x{04FF}]/u', $text)) {
            return 'ru'; // Russian
        }
        if (preg_match('/[\x{0600}-\x{06FF}]/u', $text)) {
            return 'ar'; // Arabic
        }

        // ✅ DETEKSI BAHASA EROPA BERDASARKAN KATA KUNCI
        $languageKeywords = [
            'nl' => ['aandelen', 'beurs', 'analyse', 'prijs', 'waarde'],
            'fr' => ['action', 'bourse', 'analyse', 'prix', 'valeur'],
            'de' => ['aktie', 'börse', 'analyse', 'preis', 'wert'],
            'es' => ['acción', 'bolsa', 'análisis', 'precio', 'valor'],
            'it' => ['azioni', 'borsa', 'analisi', 'prezzo', 'valore'],
            'pt' => ['ações', 'bolsa', 'análise', 'preço', 'valor'],
            'id' => ['saham', 'bursa', 'analisis', 'harga', 'nilai'],
        ];

        foreach ($languageKeywords as $lang => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($textLower, $keyword)) {
                    return $lang;
                }
            }
        }

        // Default to English
        return 'en';
    }
}
