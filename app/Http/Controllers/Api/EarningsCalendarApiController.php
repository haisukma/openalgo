<?php
// app/Http/Controllers/Api/EarningsCalendarApiController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Alpha\EarningsCalendarRequest;
use App\Http\Resources\EarningsCalendarResource;
use App\Services\Interfaces\EarningsCalendarServiceInterface;

class EarningsCalendarApiController extends Controller
{
    public function __construct(private readonly EarningsCalendarServiceInterface $svc) {}

    public function index(EarningsCalendarRequest $req)
    {
        $h  = $req->query('horizon', '3month');
        $d  = (int) $req->query('days', 14);
        $dt = $req->query('date');

        $data = $this->svc->getWindow($h, $d, $dt);

        return response()->json([
            'status'  => true,
            'code'    => 200,
            'message' => 'OK',
            'data'    => [
                'selected_date' => $data['selectedDate'],
                'rows'          => EarningsCalendarResource::collection(collect($data['rows'])),
            ],
            'meta'    => [
                'horizon' => $data['horizon'],
                'days'    => $data['days'],
                'source'  => $data['source'],
                'dates'   => array_map(fn($rows) => count($rows), $data['byDate']), // date => count
            ],
        ]);
    }
}
