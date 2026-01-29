<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use App\Services\Interfaces\AiStockServiceInterface;

class AiStockService implements AiStockServiceInterface
{
    protected string $fastapiBaseUrl;

    public function __construct()
    {
        $this->fastapiBaseUrl = rtrim(env('FASTAPI_URL', 'http://127.0.0.1:8007'), '/');
    }

    /**
     * ====================================================
     *  IMPLEMENTASI METHOD SESUAI INTERFACE
     * ====================================================
     */

    public function getDjia()
    {
        return $this->makeApiRequest('/djia', 'GET');
    }

    public function getNasdaq100()
    {
        return $this->makeApiRequest('/nasdaq100', 'GET');
    }

    public function getSp500()
    {
        return $this->makeApiRequest('/sp500', 'GET');
    }

    public function getStockInfo(string $symbol)
    {
        return $this->makeApiRequest('/stock/info', 'GET', ['symbol' => $symbol]);
    }

    public function getChart(string $symbol)
    {
        return $this->makeApiRequest('/stock/chart', 'GET', ['symbol' => $symbol], [], 'binary');
    }

    public function getDividends(string $symbol)
    {
        return $this->makeApiRequest('/stock/dividends', 'GET', ['symbol' => $symbol]);
    }

    public function getFinancials(string $symbol)
    {
        return $this->makeApiRequest('/stock/financials', 'GET', ['symbol' => $symbol]);
    }

    public function searchStocks(string $query)
    {
        return $this->makeApiRequest('/stock/search', 'GET', ['query' => $query]);
    }

    /**
     * CHAT (dengan question auto-generate)
     */
    public function chat(string $question, string $symbols = '', string $language = 'en')
    {
        if (empty(trim($question))) {
            if (!empty($symbols)) {
                $symbolList = array_filter(array_map('trim', explode(',', $symbols)));
                $question = "Provide financial analysis for " . implode(', ', $symbolList);
            } else {
                return [
                    'error' => 'Pertanyaan tidak boleh kosong.',
                    'status' => 400
                ];
            }
        }

        $bodyData = [
            'question' => $question,
            'language' => $language
        ];

        if (!empty($symbols)) {
            $bodyData['symbols'] = $symbols;
        }

        $response = $this->makeApiRequest('/chat', 'POST', [], $bodyData);

        if (isset($response['answer'])) {
            $response['answer'] = $this->cleanAiOutput($response['answer']);
        }

        return $response;
    }

    /**
     * Analisis simbol saham tanpa question
     */
    public function analyzeSymbols(string $symbols, string $language = 'en')
    {
        if (empty($symbols)) {
            return ['error' => 'Symbols tidak boleh kosong'];
        }

        $bodyData = [
            'symbols' => $symbols,
            'language' => $language
        ];

        $response = $this->makeApiRequest('/analyze_symbols', 'POST', [], $bodyData);

        if (isset($response['analysis'])) {
            $response['analysis'] = $this->cleanAiOutput($response['analysis']);
        }

        return $response;
    }

    /**
     * Membersihkan output AI
     */
    private function cleanAiOutput(string $text): string
    {
        $text = preg_replace('/~~(.*?)~~/', '$1', $text);
        $text = preg_replace('/\*(.*?)\*/', '$1', $text);
        $text = preg_replace('/_(.*?)_/', '$1', $text);
        $text = str_replace('~', '', $text);

        $text = strip_tags($text);

        $text = preg_replace('/\s+/', ' ', $text);

        return trim($text);
    }

    /**
     * Helper request ke FastAPI
     */
    private function makeApiRequest(
        string $endpoint,
        string $method = 'GET',
        array $queryParams = [],
        array $bodyData = [],
        string $responseType = 'json'
    ) {
        $http = Http::timeout(30);
        $url = "{$this->fastapiBaseUrl}{$endpoint}";

        if (!empty($queryParams)) {
            $url .= '?' . http_build_query($queryParams);
        }

        try {
            if ($method === 'POST') {
                $response = $http->asForm()->post($url, $bodyData);
            } else {
                $response = $http->get($url);
            }

        } catch (\Exception $e) {
            return [
                'error' => 'Exception during FastAPI request',
                'message' => $e->getMessage(),
                'status' => 500
            ];
        }

        if ($response->failed()) {
            return [
                'error' => 'Failed to fetch data from FastAPI',
                'status' => $response->status(),
                'body' => $response->body(),
            ];
        }

        if ($responseType !== 'json') {
            return $response->body();
        }

        return $response->json();
    }
}
