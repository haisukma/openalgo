<?php
// app/Http/Controllers/SymbolController.php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MdSymbol;

class SymbolController extends Controller
{
    public function search(Request $request)
    {
        $q = $request->input('q');
        $symbols = MdSymbol::active()
            ->where(function ($query) use ($q) {
                $query->where('symbol', 'like', "%{$q}%")
                      ->orWhere('name', 'like', "%{$q}%");
            })
            ->limit(20)
            ->get(['id','symbol','name','exchange','asset_type']);

        return response()->json($symbols);
    }
}
