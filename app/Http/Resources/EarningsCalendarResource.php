<?php
// app/Http/Resources/EarningsCalendarResource.php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class EarningsCalendarResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'symbol'             => $this['symbol'] ?? null,
            'name'               => $this['name'] ?? null,
            'report_date'        => $this['reportDate'] ?? null,
            'fiscal_date_ending' => $this['fiscalDateEnding'] ?? null,
            'estimate'           => isset($this['estimate']) && $this['estimate'] !== '' ? (float)$this['estimate'] : null,
            'currency'           => $this['currency'] ?? null,
            'time'               => $this['time'] ?? null,
        ];
    }
}
