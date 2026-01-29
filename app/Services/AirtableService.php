<?php

namespace App\Services;

use App\Services\Interfaces\AirtableServiceInterface;
use App\Repositories\Interfaces\AirtableRepositoryInterface;

class AirtableService implements AirtableServiceInterface
{
    protected $repo;

    public function __construct(AirtableRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function getTrades(): array
    {
        return $this->repo->getAll();
    }
}
