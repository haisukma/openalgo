<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CompanyDividendApiResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'ex_dividend_date' => $this['ex_dividend_date'] ?? null,
            'declaration_date' => $this['declaration_date'] ?? null,
            'record_date'      => $this['record_date'] ?? null,
            'payment_date'     => $this['payment_date'] ?? null,
            'amount'           => $this['amount'] ?? null,
        ];
    }
}
