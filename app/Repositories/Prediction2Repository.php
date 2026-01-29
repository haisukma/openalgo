<?php

namespace App\Repositories;

use App\Repositories\Interfaces\Prediction2RepositoryInterface;
use Illuminate\Support\Facades\Http;

class Prediction2Repository implements Prediction2RepositoryInterface
{
    protected string $baseUrl;

    public function __construct()
    {
        // Ambil base URL FastAPI dari config/services.php
        $this->baseUrl = rtrim(config('services.fastapi.base_url'), '/');
    }

    /**
     * Send request to FastAPI for prediction.
     */
    public function getPrediction(array $params): array
    {
        try {
            $response = Http::timeout(20)->post("{$this->baseUrl}/predict", $params);

            if ($response->failed()) {
                return [
                    'success' => false,
                    'error'   => 'FastAPI response failed',
                    'status'  => $response->status(),
                    'details' => $response->json(),
                ];
            }

            return [
                'success' => true,
                'data'    => $response->json(),
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error'   => 'Cannot connect to FastAPI',
                'details' => $e->getMessage(),
            ];
        }
    }
}
