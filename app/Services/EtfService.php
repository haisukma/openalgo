<?php

namespace App\Services;

use App\Repositories\Interfaces\EtfRepositoryInterface;
use App\Services\Interfaces\EtfServiceInterface;

class EtfService implements EtfServiceInterface
{
    protected $repository;

    public function __construct(EtfRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function getAllEtfs(): array
    {
        return $this->repository->getEtfData();
    }
}
