<?php

namespace App\Repositories\Interfaces;

interface Prediction2RepositoryInterface
{
    /**
     * Request prediction result from FastAPI backend.
     *
     * @param array $params
     *   Required keys:
     *     - symbol : string
     *     - window_size : int
     *     - train_split_size : float
     *     - num_epoch : int
     *
     * @return array Response from FastAPI
     */
    public function getPrediction(array $params): array;
}
