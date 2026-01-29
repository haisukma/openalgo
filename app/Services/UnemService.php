<?php

namespace App\Services;

use App\Services\Interfaces\UnemServiceInterface;
use App\Repositories\Interfaces\UnemRepositoryInterface;

class UnemService implements UnemServiceInterface
{
    protected UnemRepositoryInterface $repository;

    public function __construct(UnemRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function getDataWithStats(): array
    {
        $data = $this->repository->getUnemploymentData();

        // Convert kolom jadi numeric
        foreach ($data as &$row) {
            if (isset($row['UNRATE'])) {
                $row['UNRATE'] = (float) $row['UNRATE'];
            }
            if (isset($row['pct_change'])) {
                $row['pct_change'] = round((float) $row['pct_change'], 2); // ✅ dibulatkan 2 digit
            } else {
                $row['pct_change'] = null;
            }
        }

        return $data;
    }
}
