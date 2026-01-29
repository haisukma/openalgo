<?php

namespace App\Services;

use App\Repositories\Interfaces\TechnicalAnalysisScreenerRepositoryInterface;
use App\Services\Interfaces\TechnicalAnalysisScreenerServiceInterface;

class TechnicalAnalysisScreenerService implements TechnicalAnalysisScreenerServiceInterface
{
    protected $repository;

    public function __construct(TechnicalAnalysisScreenerRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    // ✅ Dipanggil DataTables Controller (server-side)
    public function baseQuery()
    {
        return $this->repository->baseQuery();
    }

    // ✅ Jika Anda masih butuh untuk halaman non server-side
    public function dataTables($request)
    {
        return $this->repository->dataTables($request);
    }

    // ✅ Untuk paginasi biasa
    public function getScreenerData(array $filters = [], int $perPage = 20)
    {
        return $this->repository->getAll($filters, $perPage);
    }
}
