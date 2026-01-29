<?php

namespace App\Services;

use App\Repositories\IPORepositoryInterface;

class IPOService implements IPOServiceInterface
{
    protected $repository;

    public function __construct(IPORepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function getAllIPOData(): array
    {
        $data = $this->repository->getIPOData();

        // Di sini bisa ditambahkan logika filtering / sorting jika diperlukan
        return $data;
    }
}
