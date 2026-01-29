<?php

namespace App\Repositories;

use App\Repositories\Interfaces\UnemRepositoryInterface;

class UnemRepository implements UnemRepositoryInterface
{
    protected string $filePath;

    public function __construct()
    {
        $this->filePath = storage_path('app/public/unem.csv');
    }

    public function getUnemploymentData(): array
    {
        if (!file_exists($this->filePath)) {
            return [];
        }

        $rows = array_map('str_getcsv', file($this->filePath));
        $header = array_shift($rows);

        $data = [];
        foreach ($rows as $row) {
            $data[] = array_combine($header, $row);
        }

        return $data;
    }
}
