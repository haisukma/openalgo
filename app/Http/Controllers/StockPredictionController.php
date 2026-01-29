<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class StockPredictionController extends Controller
{
    public function index()
    {
        return view('airecommended.prediksi', [
            'data' => null,
            'symbol' => null,
        ]);
    }

    public function predict(Request $request)
    {
        $request->validate([
            'symbol' => 'required|string|max:10',
            'window_size' => 'nullable|integer|min:5|max:200',
            'train_split_size' => 'nullable|numeric|min:0.5|max:0.95',
            'num_epoch' => 'nullable|integer|min:1|max:300',
        ]);

        $symbol = strtoupper($request->input('symbol'));
        $windowSize = $request->input('window_size', 20);
        $trainSplit = $request->input('train_split_size', 0.8);
        $numEpoch = $request->input('num_epoch', 50);

        $fastApiUrl = config('services.fastapi.url', 'http://127.0.0.1:8005');

        try {
            $response = Http::timeout(620)->post($fastApiUrl . '/predict', [
                'symbol' => $symbol,
                'window_size' => (int)$windowSize,
                'train_split_size' => (float)$trainSplit,
                'num_epoch' => (int)$numEpoch,
            ]);

            if ($response->failed()) {
                return back()->withErrors('Gagal memanggil FastAPI: ' . $response->body())
                             ->withInput();
            }

            $data = $response->json();

            return view('airecommended.prediksi', compact('data', 'symbol', 'windowSize', 'trainSplit', 'numEpoch'));

        } catch (\Throwable $e) {
            return back()->withErrors('Terjadi kesalahan: ' . $e->getMessage())->withInput();
        }
    }
}
