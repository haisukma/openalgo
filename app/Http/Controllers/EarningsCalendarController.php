<?php
// app/Http/Controllers/Web/EarningsCalendarController.php
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Alpha\EarningsCalendarRequest;
use App\Services\Interfaces\EarningsCalendarServiceInterface;
use App\Services\Interfaces\CompanyOverviewServiceInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class EarningsCalendarController extends Controller
{
    public function __construct(
        private readonly EarningsCalendarServiceInterface $svc,
        private readonly CompanyOverviewServiceInterface $overview
    ) {}

    public function index(EarningsCalendarRequest $req)
    {
        try {
            $h  = $req->query('horizon', '3month');
            $d  = (int) $req->query('days', 14);
            $dt = $req->query('date');

            $data = $this->svc->getWindow($h, $d, $dt);

            // ============== Enrich Market Cap ==============
            $ttl = (int) config('services.alphavantage.cache_ttl', 300);

            // ambil unique symbol dari rows aktif
            $symbols = collect($data['rows'] ?? [])->pluck('symbol')->filter()->unique();

            $caps = [];
            foreach ($symbols as $sym) {
                $caps[$sym] = Cache::remember("av:overview:mc:{$sym}", $ttl, function () use ($sym) {
                    $ov = $this->overview->getOverview($sym); // service overview
                    return isset($ov['MarketCapitalization']) ? (float) $ov['MarketCapitalization'] : null;
                });
            }

            // tempel market_cap ke setiap row
            $rows = collect($data['rows'] ?? [])->map(function ($r) use ($caps) {
                $sym = $r['symbol'] ?? null;

                // normalisasi value menjadi integer/NULL
                $val = $sym && isset($caps[$sym]) ? $caps[$sym] : null;
                if (is_string($val)) {
                    $val = (int) preg_replace('/[^\d]/', '', $val); // buang koma/dll
                } elseif (is_numeric($val)) {
                    $val = (int) $val;
                } else {
                    $val = null;
                }

                $r['market_cap'] = $val;
                return $r;
            })
                // === HANYA tampilkan yang punya market cap valid > 0 ===
                ->filter(fn($r) => !empty($r['market_cap']) && (int)$r['market_cap'] > 0)
                ->values()
                ->all();
            // ==============================================

            return view('alphavantage.earnings.index', [
                'horizon'      => $data['horizon'] ?? $h,
                'days'         => $data['days'] ?? $d,
                'source'       => $data['source'] ?? 'default',
                'selectedDate' => $data['selectedDate'] ?? $dt,
                'dateGroups'   => $data['byDate'] ?? [],
                'rows'         => $rows, // <-- rows sudah ada market_cap
                'headerDate'   => isset($data['selectedDate'])
                    ? Carbon::parse($data['selectedDate'])->format('M j, Y')
                    : null,
            ]);
        } catch (\Exception $e) {
            return $this->fallbackResponse(
                $req->query('horizon', '3month'),
                (int) $req->query('days', 14),
                $req->query('date')
            );
        }
    }

    private function fallbackResponse($horizon, $days, $date)
    {
        return view('alphavantage.earnings.index', [
            'horizon'      => $horizon,
            'days'         => $days,
            'source'       => 'fallback',
            'selectedDate' => $date,
            'dateGroups'   => [],
            'rows'         => [],
            'headerDate'   => $date ? Carbon::parse($date)->format('M j, Y') : null,
        ]);
    }

    public function simple()
    {
        return "Hello World";
    }
}
