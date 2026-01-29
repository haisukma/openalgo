<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use App\Services\Interfaces\Prediction2ServiceInterface;

class Prediction2Service implements Prediction2ServiceInterface
{
    protected string $fastapiBaseUrl;

    public function __construct()
    {
        $this->fastapiBaseUrl = rtrim(env('FASTAPI_URL1', 'http://127.0.0.1:8005'), '/');
    }

    /**
     * Kirim symbol ke FastAPI → hasil prediksi LLM
     */
    public function predict(
        string $symbol,
        int $windowSize = 30,
        float $trainSplit = 0.8,
        int $numEpoch = 50
    ) {
        $symbol = strtoupper(trim($symbol));

        if ($symbol === '') {
            return [
                'success' => false,
                'error'   => 'Symbol is required.'
            ];
        }

        // body POST hanya dengan key yang dikenali FastAPI
        $params = [
            'symbol'     => $symbol,
            'windowSize' => $windowSize,
            'trainSplit' => $trainSplit,
            'numEpoch'   => $numEpoch,
        ];

        return $this->makeApiRequest('/predict', 'POST', $params);
    }

    /**
     * Helper untuk request ke FastAPI
     */
    private function makeApiRequest(
        string $endpointOrUrl,
        string $method = 'GET',
        array $params = [],
        string $responseType = 'json',
        bool $fullUrl = false
    ) {
        $http = Http::timeout(20);
        $url  = $fullUrl ? $endpointOrUrl : "{$this->fastapiBaseUrl}{$endpointOrUrl}";

        try {
            $response = ($method === 'POST')
                ? $http->post($url, $params)   // Laravel Http::post otomatis JSON
                : $http->get($url, $params);

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error'   => 'FastAPI connection error',
                'details' => $e->getMessage()
            ];
        }

        if ($response->failed()) {
            return [
                'success' => false,
                'error'   => 'FastAPI returned error',
                'status'  => $response->status(),
                'body'    => $response->body()
            ];
        }

        return [
            'success' => true,
            'data'    => $responseType === 'json'
                ? $response->json()
                : $response->body()
        ];
    }
}
