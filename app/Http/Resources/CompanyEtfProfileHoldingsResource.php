<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CompanyEtfProfileHoldingsResource extends JsonResource
{
    public function toArray($request)
    {
        $symbol   = $this['symbol']  ?? null;
        $profile  = $this['profile'] ?? null;
        $holdings = $this['holdings'] ?? [];

        return [
            'symbol'  => $symbol,
            'profile' => [
                'net_assets'         => $profile['net_assets']         ?? null,
                'net_expense_ratio'  => $profile['net_expense_ratio']  ?? null,
                'portfolio_turnover' => $profile['portfolio_turnover'] ?? null,
                'dividend_yield'     => $profile['dividend_yield']     ?? null,
                'inception_date'     => $profile['inception_date']     ?? null,
                'leveraged'          => $profile['leveraged']          ?? null,
                'sectors'            => $profile['sectors']            ?? [],
            ],
            'holdings' => array_map(fn($h) => [
                'symbol'      => $h['symbol'],
                'description' => $h['description'],
                'weight'      => $h['weight'],
            ], $holdings ?? []),
        ];
    }
}
