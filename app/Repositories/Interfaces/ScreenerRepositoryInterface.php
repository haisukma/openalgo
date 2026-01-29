<?php
namespace App\Repositories\Interfaces;

interface ScreenerRepositoryInterface
{
    /**
     * Ambil semua data stockscreener dari file CSV
     *
     * @return array
     */
    public function getAll(): array;
}
