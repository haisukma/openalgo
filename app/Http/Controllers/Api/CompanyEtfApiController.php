<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CompanyEtfApiRequest;
use App\Http\Resources\CompanyEtfProfileHoldingsResource;
use App\Http\Resources\Collections\BaseResourceCollection;
use App\Services\Interfaces\CompanyEtfServiceInterface;

class CompanyEtfApiController extends Controller
{
    public function __construct(
        protected CompanyEtfServiceInterface $CompanyEtfService
    ) {}

    public function profileHoldings(CompanyEtfApiRequest $request)
    {
        try {
            $params = $request->validated();
            $symbol = strtoupper($params['symbol'] ?? 'QQQ');

            if (!preg_match('/^[A-Z.\-]{1,10}$/', $symbol)) {
                return response()->json([
                    'status'  => false,
                    'code'    => 422,
                    'message' => 'Invalid symbol format',
                    'data'    => null,
                ], 422);
            }

            [$profile, $holdings] = $this->CompanyEtfService->getProfileAndHoldings($symbol);

            if (empty($profile) && empty($holdings)) {
                return response()->json([
                    'status'  => false,
                    'code'    => 429,
                    'message' => 'No data (possibly rate-limited). Try again later.',
                    'data'    => null,
                ], 429);
            }

            $collection = collect([[
                'symbol'   => $symbol,
                'profile'  => $profile,
                'holdings' => $holdings,
            ]]);

            return new BaseResourceCollection(
                $collection,
                CompanyEtfProfileHoldingsResource::class
            );
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'code'    => 500,
                'message' => 'Server Error: ' . $e->getMessage(),
                'data'    => null,
            ], 500);
        }
    }
}
