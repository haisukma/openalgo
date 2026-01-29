<?php

namespace App\Services\Interfaces;

interface Prediction2ServiceInterface
{
    /**
     * Predict stock prices using FastAPI GPT-based prediction.
     *
     * @param string $symbol
     * @param int $windowSize
     * @param float $trainSplit
     * @param int $numEpoch
     * @return array
     */
    public function predict(string $symbol, int $windowSize, float $trainSplit, int $numEpoch = 50);
}
