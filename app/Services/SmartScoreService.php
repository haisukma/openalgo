<?php

namespace App\Services;

use App\Repositories\Interfaces\SmartScoreRepositoryInterface;
use Illuminate\Support\Facades\Log;

class SmartScoreService implements Interfaces\SmartScoreServiceInterface
{
    protected SmartScoreRepositoryInterface $repository;

    public function __construct(SmartScoreRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function getFilteredScores($filters)
    {
        // Log input filters
        Log::info('SmartScoreService - Raw filters:', $filters);
        
        // Normalize filters
        $normalizedFilters = $this->normalizeFilters($filters);
        
        Log::info('SmartScoreService - Normalized filters:', $normalizedFilters);
        
        // Panggil repository dengan filters yang sudah dinormalisasi
        $results = $this->repository->getFiltered($normalizedFilters);
        
        Log::info('SmartScoreService - Results:', [
            'total' => $results->total(),
            'first_item' => $results->first() ? $results->first()->symbol : 'No results'
        ]);
        
        return $results;
    }
    
    /**
     * Normalize filter values
     */
    private function normalizeFilters($filters)
    {
        $normalized = [];
        
        foreach ($filters as $key => $value) {
            if ($value === null || $value === '') {
                continue; // Skip null/empty values
            }
            
            switch ($key) {
                case 'symbol':
                    // Uppercase dan trim symbol
                    $normalized[$key] = strtoupper(trim($value));
                    break;
                    
                case 'sector':
                case 'exchange':
                    // Trim saja untuk sector dan exchange
                    $normalized[$key] = trim($value);
                    break;
                    
                case 'min_score':
                    // Convert ke integer
                    $normalized[$key] = (int) $value;
                    break;
                    
                default:
                    $normalized[$key] = $value;
                    break;
            }
        }
        
        return $normalized;
    }
}