<?php

namespace App\Http\Controllers\Website;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;

class BannerContoller extends Controller
{

    public function __construct()
    {
        $this->middleware('permission:manage-banner', ['only' => ['index', 'store']]);
    }

    /**
     * public function index()
     * Index function that returns compacted hero settings data in form of an array.
     */
    public function index()
    {
        $settings   = Setting::where('type', 'hero_settings')->get();
        $hero       = $settings->pluck('value', 'name')->toArray();
            return view('website.page.banner.index', compact('hero'));
    }

    /**
     * Store hero section data
     *
     * @param Request $request
     * @return void
     * @throws Throwable $th
     */
    public function store(Request $request)
    {
        try {
            $request->validate([
                'hero_title'            => 'required|string|max:255',
                'hero_subtitle'         => 'required|string|max:255',
                'hero_description'      => 'required|string',

                'button_get_started'    => 'required|string|max:255',
                'get_started_url'       => 'required|url',

                'button_download_app'   => 'required|string|max:255',
                'download_app_url'      => 'required|url',

                'hero_background_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
                'hero_main_image'       => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
                'hero_mobile_image'     => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            ]);

            $fields = [
                'hero_title'            => 'text',
                'hero_subtitle'         => 'text',
                'hero_description'      => 'text',

                'button_get_started'    => 'text',
                'get_started_url'       => 'text',

                'button_download_app'   => 'text',
                'download_app_url'      => 'text',

                'hero_background_image' => 'image',
                'hero_main_image'       => 'image',
                'hero_mobile_image'     => 'image',
            ];

            foreach ($fields as $name => $type) {
                if ($type === 'image' && $request->hasFile($name)) {
                    $path = $request->file($name)->store('settings/hero', 'public');
                    Setting::updateOrCreate(
                        ['name' => $name],
                        ['value' => $path, 'type' => 'hero_settings']
                    );
                } else {
                    if ($request->has($name)) {
                        Setting::updateOrCreate(
                            ['name' => $name],
                            ['value' => $request->input($name), 'type' => 'hero_settings']
                        );
                    }
                }
            }
                return back()->with('success', __('Hero section updated successfully.'));   
        } catch (\Throwable $th) {
            Log::error("Error Updating Hero Section: " . $th->getMessage());
            return back()->with('error', __('Something went wrong. Please try again.'));
        }
    }
}
