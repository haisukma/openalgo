<?php
// app/Services/Interfaces/EarningsCalendarServiceInterface.php
namespace App\Services\Interfaces;

interface EarningsCalendarServiceInterface
{
    /**
     * Window filter (next N days) + group by date; return list per tanggal & rows untuk tanggal terpilih.
     * @return array{
     *   horizon:string, days:int, source:string, selectedDate:?string,
     *   byDate: array<string, array<int,array>>,
     *   rows: array<int,array>
     * }
     */
    public function getWindow(string $horizon, int $days, ?string $selectedDate): array;
}
