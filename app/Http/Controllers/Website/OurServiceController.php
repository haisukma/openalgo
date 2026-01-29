<?php

namespace App\Http\Controllers\Website;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;

class OurServiceController extends Controller
{

    public function __construct()
    {
        $this->middleware('permission:manage-our-service', ['only' => ['index', 'store']]);
    }
    /**
     * * index function
     * 
     * Returns view('website.page.our-service.index')
     */
    public function index()
    {
        return view('website.page.our-service.index');
    }

    /**
     * Store our service settings.
     * 
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable
     */
    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
                if ($request->hasFile('about_image')) {
                    $path = $request->file('about_image')->store('our-service', 'public');

                    Setting::updateOrCreate(
                        ['name' => 'about_image'], 
                        [
                            'value' => $path,
                            'type'  => 'ourservice_settings'
                        ]
                    );
                }

                $fields = [
                    'about_subtitle',
                    'about_title',
                    'about_description'
                ];

                foreach ($fields as $field) {
                    Setting::updateOrCreate(
                        ['name' => $field],
                        [
                            'value' => $request->$field,
                            'type'  => 'ourservice_settings'
                        ]
                    );
                }

                $aboutItems = $request->items ?? [];
                Setting::updateOrCreate(
                    ['name' => 'about_items'],
                    [
                        'value' => json_encode($aboutItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'type'  => 'ourservice_settings'
                    ]
                );
                DB::commit();
                    return redirect()->route('settings.our-service.index')->with('success', 'Our service updated successfully.');        
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error Store Our Service: " . $th->getMessage());
                return redirect()->route('settings.our-service.index')->with('error', 'Failed to store our service.');
        }
    }
}
