<?php

namespace App\Http\Controllers\Website;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Http\Requests\Website\FooterStore;

class FooterController extends Controller
{
    
    /**
     * Return the footer settings data in form of an array.
     */
    public function index()
    {
        $settings   = Setting::where('type', 'footer_settings')->get();
        $footers    = $settings->pluck('value', 'name')->toArray();
            return view('website.page.footer.index', compact('footers'));
    }

    /**
     * Store footer settings.
     *
     * @param \App\Http\Requests\Website\FooterStore $request
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws \Throwable
     */
    public function store(FooterStore $request)
    {
        DB::beginTransaction();
        try {
            $data = $request->validated();
            foreach ($data as $key => $value) {
                Setting::updateOrCreate(
                    ['name' => $key],
                    [
                        'value' => $value,
                        'type'  => 'footer_settings'
                    ]
                );
            }
            DB::commit();
                return redirect()->route('settings.footer.index')->with('success', 'Footer settings updated successfully.');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error Settings Footer: " . $th->getMessage());
                return redirect()->route('settings.footer.index')->with('error', 'Failed to update footer settings.');
        }            
    }
}
