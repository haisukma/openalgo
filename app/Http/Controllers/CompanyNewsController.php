<?php

// app/Http/Controllers/Company/CompanyNewsController.php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Interfaces\NewsSentimentServiceInterface;

class CompanyNewsController extends Controller
{
    public function __construct(
        private NewsSentimentServiceInterface $svc
    ) {}

    public function index(Request $req, string $symbol)
    {
        $limit  = (int) $req->input('limit', 10);
        $sort   = $req->input('sort', 'LATEST');
        $topics = $req->input('topics'); // optional comma separated

        // ambil data dari service (service → repository → client)
        $data   = $this->svc->fetch($symbol, [
            'limit'  => $limit,
            'sort'   => $sort,
            'topics' => $topics,
        ]);

        return view('alphavantage.company_news.show', [
            'symbol'  => strtoupper($symbol),
            'items'   => $data['items'] ?? [],
            'summary' => $data['summary'] ?? [],
            'meta'    => $data['meta'] ?? [],
            'query'   => compact('limit', 'sort', 'topics'),
        ]);
    }
}
