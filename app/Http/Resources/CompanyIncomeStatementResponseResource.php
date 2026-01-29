<?php
// app/Http/Resources/CompanyIncomeStatementResponseResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CompanyIncomeStatementResponseResource extends JsonResource
{
    public function toArray($request)
    {
        // $this: ['symbol' => 'IBM', 'annualReports'| 'quarterlyReports' => [rows]]
        $reportKey = isset($this['quarterlyReports']) ? 'quarterlyReports' : 'annualReports';

        return [
            'symbol' => $this['symbol'],
            $reportKey => CompanyIncomeStatementApiResource::collection(
                collect($this[$reportKey] ?? [])
            ),
        ];
    }
}
