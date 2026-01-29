<?php
namespace App\Services\Interfaces;

interface OptionServiceInterface
{
    public function getOptionData(string $symbol): array;
}
