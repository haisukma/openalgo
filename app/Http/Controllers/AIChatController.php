<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class AIChatController extends Controller
{
    private $alphaVantageKey;

    public function __construct()
    {
        $this->alphaVantageKey = env('ALPHAVANTAGE_API_KEY', 'F8A2XKW6MPZ3239Z');
    }

    public function showForm()
    {
        return view('ai-chat.form');
    }

    public function sendMessage(Request $request)
    {
        Log::info('🎯 [FIXED] Request received', [
            'question'    => $request->question,
            'language'    => $request->language,
            'session_id'  => $request->session_id,
            'has_files'   => $request->hasFile('files'),
        ]);

        try {
            // ✅ File validation
            if ($request->hasFile('files')) {
                $validator = Validator::make($request->all(), [
                    'files.*' => 'max:10240',
                    'files'   => 'max:5'
                ]);

                if ($validator->fails()) {
                    return response()->json([
                        'error'   => 'File validation failed',
                        'details' => $validator->errors()->first(),
                        'answer'  => 'File too large or too many files. Max 5 × 10MB.'
                    ], 400);
                }
            }

            // ✅ Choose endpoint
            $fastApiBaseUrl = env('FASTAPI_URL', 'http://localhost:8007');
            $fastApiEndpoint = $request->hasFile('files')
                ? $fastApiBaseUrl . '/universal_analysis'
                : $fastApiBaseUrl . '/chat';

            Log::info('🔗 Using FastAPI endpoint: ' . $fastApiEndpoint);

            $response = null;

            // ✅ Multipart if files exist
            if ($request->hasFile('files')) {
                $multipartData = $this->prepareMultipartData($request);

                Log::debug('📤 Sending MULTIPART to FastAPI:', [
                    'question' => $request->question,
                    'endpoint' => $fastApiEndpoint
                ]);

                $response = Http::timeout(120)
                    ->asMultipart()
                    ->post($fastApiEndpoint, $multipartData);

            } else {
                // ✅ FIXED: Kirim sebagai FORM DATA dengan field "question"
                $formData = $this->prepareFormData($request);

                Log::debug('📤 Sending FORM DATA to FastAPI:', $formData);

                $response = Http::timeout(30)
                    ->asForm() // ✅ PERUBAHAN PENTING: asForm() bukan asJson()
                    ->post($fastApiEndpoint, $formData);
            }

            // ✅ Log response
            Log::info('📨 FastAPI Response', [
                'status'    => $response->status(),
                'endpoint'  => $fastApiEndpoint,
                'success'   => $response->successful()
            ]);

            // ✅ Successful
            if ($response->successful()) {
                $responseData = $response->json();
                Log::debug('✅ FastAPI Success Response:', $responseData);
                return response()->json($responseData);
            }

            // ✅ Error handling
            Log::error('❌ FastAPI Error Response', [
                'status' => $response->status(),
                'body' => $response->body(),
                'endpoint' => $fastApiEndpoint
            ]);

            return response()->json([
                'error'  => 'FastAPI error: ' . $response->status(),
                'answer' => 'AI service temporarily unavailable.',
                'mode'   => 'error'
            ], 500);

        } catch (\Exception $e) {
            Log::error('💥 [FIXED] Exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error'  => $e->getMessage(),
                'answer' => 'Service unavailable.',
                'mode'   => 'error'
            ], 500);
        }
    }

    // ✅ FIXED: Gunakan Form Data, bukan JSON
    private function prepareFormData(Request $request): array
    {
        $data = [
            'question' => $request->question, // ✅ FIELD YANG BENAR: 'question'
            'session_id' => $request->session_id ?: 'session_' . time(),
            'language' => $request->language ?: 'en',
        ];

        if ($request->filled('symbols')) {
            $data['symbols'] = $request->symbols;
        }

        return $data;
    }

    // ✅ FIXED: Multipart juga gunakan 'question'
    private function prepareMultipartData(Request $request): array
    {
        $multipart = [
            ['name' => 'question', 'contents' => $request->question], // ✅ FIELD YANG BENAR: 'question'
            ['name' => 'session_id', 'contents' => $request->session_id ?: 'session_' . time()],
            ['name' => 'language', 'contents' => $request->language ?: 'en'],
            ['name' => 'analysis_type', 'contents' => $this->detectAnalysisType($request->question)]
        ];

        if ($request->filled('symbols')) {
            $multipart[] = ['name'=>'symbols','contents'=>$request->symbols];
        }

        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                $multipart[] = [
                    'name'     => 'files',
                    'contents' => fopen($file->getRealPath(), 'r'),
                    'filename' => $file->getClientOriginalName(),
                    'headers'  => ['Content-Type'=>$file->getMimeType()]
                ];
            }
        }

        return $multipart;
    }

    private function detectAnalysisType(?string $q): string
    {
        if (!$q) return 'auto';

        $q = strtolower($q);

        foreach (['rsi','macd','technical','pattern'] as $k) {
            if (str_contains($q,$k)) return 'technical';
        }

        foreach (['fundamental','earning','revenue','dividend'] as $k) {
            if (str_contains($q,$k)) return 'fundamental';
        }

        return 'auto';
    }

    // Hapus method-method yang tidak perlu untuk simplification
    private function isStockDataQuestion(string $question): bool
    {
        $q = strtolower($question);

        $keywords = [
            'price', 'harga', 'stock', 'saham', 'open', 'close',
            'high', 'low', 'volume', 'market cap', 'rsi', 'macd',
            'moving average', 'technical'
        ];

        foreach ($keywords as $k) {
            if (str_contains($q, $k)) {
                return true;
            }
        }

        return false;
    }

    private function extractSymbols(string $question, ?string $userSymbols): array
    {
        $symbols = [];

        if ($userSymbols) {
            $symbols = array_merge(
                $symbols,
                explode(',', str_replace(' ', '', $userSymbols))
            );
        }

        $preset = ['TSLA','AAPL','MSFT','GOOGL','AMZN','NVDA','META','NFLX','GOOG'];
        $upper  = strtoupper($question);

        foreach ($preset as $sym) {
            if (str_contains($upper, $sym)) {
                $symbols[] = $sym;
            }
        }

        return array_unique($symbols);
    }
}