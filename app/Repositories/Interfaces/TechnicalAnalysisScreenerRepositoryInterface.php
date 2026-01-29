<?php

namespace App\Repositories\Interfaces;

interface TechnicalAnalysisScreenerRepositoryInterface
{
    /**
     * Server-side DataTables
     */
    public function dataTables($request);

    /**
     * Paginated list (fallback)
     */
    public function getAll(array $filters = [], int $perPage = 20);
}
