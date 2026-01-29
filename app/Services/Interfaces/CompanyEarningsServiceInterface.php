<?php

namespace App\Services\Interfaces;

interface CompanyEarningsServiceInterface
{

    /** Siapkan data lengkap untuk halaman earnings */
    public function getEarningsPageData(string $symbol): array;
}
