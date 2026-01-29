<?php
// app/Services/EarningsCalendarService.php
namespace App\Services;

use App\Repositories\Interfaces\EarningsCalendarRepositoryInterface;
use App\Services\Interfaces\EarningsCalendarServiceInterface;
use Carbon\Carbon;

class EarningsCalendarService implements EarningsCalendarServiceInterface
{
    public function __construct(private readonly EarningsCalendarRepositoryInterface $repo) {}

    public function getWindow(string $horizon, int $days, ?string $selectedDate): array
    {
        $days = max(1, $days);
        $fetched = $this->repo->fetch($horizon, 300);
        $items   = collect($fetched['items']);

        $today = Carbon::today();
        $end   = $today->copy()->addDays($days);

        $inWindow = $items->filter(function ($r) use ($today, $end) {
            $d = Carbon::createFromFormat('Y-m-d', (string)($r['reportDate'] ?? ''));
            return $d && $d->betweenIncluded($today, $end);
        })->values();

        $byDate = $inWindow->groupBy('reportDate')->sortKeys()->toArray();

        // pilih tanggal default (pertama) kalau kosong / tak valid
        if (!$selectedDate || !isset($byDate[$selectedDate])) {
            $selectedDate = array_key_first($byDate) ?: null;
        }

        $rows = $selectedDate ? $byDate[$selectedDate] : [];

        return [
            'horizon'      => in_array($horizon, ['3month', '6month', '12month']) ? $horizon : '3month',
            'days'         => $days,
            'source'       => $fetched['source'],
            'selectedDate' => $selectedDate,
            'byDate'       => $byDate,
            'rows'         => array_values($rows),
        ];
    }
}
