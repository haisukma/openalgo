<?php

namespace App\Services;

use App\Repositories\Interfaces\InsiderRepositoryInterface;
use App\Services\Interfaces\InsiderServiceInterface;

class InsiderService implements InsiderServiceInterface
{
    protected InsiderRepositoryInterface $repo;

    public function __construct(InsiderRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function getInsiderOverview(): array
    {
        return $this->repo->getAllInsiderOverview();
    }
}
