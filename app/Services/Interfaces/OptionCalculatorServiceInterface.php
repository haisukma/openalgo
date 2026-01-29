<?php

namespace App\Services\Interfaces;

interface OptionCalculatorServiceInterface
{
    public function getTickers(): array;

    public function calculate(array $data): array;
}
