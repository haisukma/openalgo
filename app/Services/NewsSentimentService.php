<?php
// app/Services/NewsSentimentService.php

namespace App\Services;

use App\Repositories\Interfaces\NewsSentimentRepositoryInterface;
use App\Services\Interfaces\NewsSentimentServiceInterface;

class NewsSentimentService implements NewsSentimentServiceInterface
{
    public function __construct(private NewsSentimentRepositoryInterface $repo) {}

    public function fetch(string $symbol, array $opts = []): array
    {
        // Bila kamu ingin menambah aturan bisnis lain, taruh di sini.
        return $this->repo->getData($symbol, $opts);
    }
}
