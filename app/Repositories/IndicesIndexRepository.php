<?php

namespace App\Repositories;

use App\Repositories\Interfaces\IndicesIndexRepositoryInterface;

class IndicesIndexRepository implements IndicesIndexRepositoryInterface
{
    public function getIndices()
    {
        $url = 'http://localhost:8022/indices';

        try {
            // ✅ GUNAKAN CODE YANG PERSIS SAMA DENGAN YANG SUCCESS DI TEST
            $context = stream_context_create(['http'=>['timeout'=>5]]);
            $result = file_get_contents($url, false, $context);
            
            if ($result) {
                $data = json_decode($result, true);
                
                if (json_last_error() === JSON_ERROR_NONE) {
                    return [
                        'data' => $data,
                        'status' => 200
                    ];
                } else {
                    throw new \Exception('JSON decode error: ' . json_last_error_msg());
                }
            } else {
                throw new \Exception('file_get_contents returned false');
            }
            
        } catch (\Exception $e) {
            return [
                'data' => ['error' => $e->getMessage()],
                'status' => 500
            ];
        }
    }
}
