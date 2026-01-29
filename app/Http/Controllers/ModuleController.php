<?php

namespace App\Http\Controllers;

use App\Models\Module;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\Admin\Module\Store;
use App\Http\Requests\Admin\Module\Update;

class ModuleController extends Controller
{
    /**
     * Set middleware for specific functions.
     * The middleware is set only for the index, create, and store methods.
     * The middleware is set only for the edit and update methods.
     * The middleware is set only for the destroy method.
     */
    public function __construct()
    {
        $this->middleware('permission:show-module', ['only' => ['index']]);
        $this->middleware('permission:create-module', ['only' => ['create','store']]);
        $this->middleware('permission:edit-module', ['only' => ['edit','update']]);
        $this->middleware('permission:delete-module', ['only' => ['destroy']]);
    }

    /**
     * Index of all modules
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $results = auth()->user()->hasRole('root') ? Module::latest()->get() : Module::whereIsOnlyRoot(0)->latest()->get();
            return view('module.index', compact('results'));
    }

    /**
     * Create a new module
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('module.create');
    }

    /**
     * Store a newly created module in storage.
     *
     * @param  \App\Http\Requests\Admin\Module\Store  $request
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable
     */
    public function store(Store $request)
    {
        try {            
            Module::create([
                'module_name'       => $request->module_name,
                'is_featured'       => $request->has('is_feature')      ? 1 : 0,
                'is_only_root'      => $request->has('is_only_root')    ? 1 : 0,
            ]);
                return redirect()->route('module.index')->with('success', 'Module created successfully.');
        } catch (\Throwable $th) {
            Log::error("Error Creating Module: " . $th->getMessage());
            return redirect()->route('module.index')->with('error', 'Module failed to create');
        }
    }

    /**
     * Edit the specified module.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $result = auth()->user()->hasRole('root') ? Module::findOrFail($id) : Module::whereIsOnlyRoot(0)->findOrFail($id);
            return view('module.edit', compact('result'));
    }

    /**
     * Update the specified module in storage.
     *
     * @param  \App\Http\Requests\Admin\Module\Update  $request
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable
     */
    public function update(Update $request)
    {
        try {
            Module::findOrFail($request->id)->update([
                'module_name'       => $request->module_name,
                'is_active'         => $request->is_active,
                'is_featured'       => $request->has('is_feature')      ? 1 : 0,
                'is_only_root'      => $request->has('is_only_root')    ? 1 : 0,
            ]);
                return redirect()->route('module.index')->with('success', 'Module updated successfully.');
        } catch (\Throwable $th) {
            Log::error("Error Updating Module: " . $th->getMessage());
            return redirect()->route('module.index')->with('error', 'Module failed to update');
        }
    }

    /**
     * Destroy the specified module from storage.
     *
     * This function attempts to delete the module identified by the given ID.
     * If the deletion is successful, it redirects to the module admin index with a success message.
     * In case of an error, it redirects with an error message.
     *
     * @param  int  $id  The ID of the module to be deleted.
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable
     */
    public function destroy($id)
    {
        try {
            $result = auth()->user()->hasRole('root') ? Module::find($id) : Module::whereIsOnlyRoot(0)->find($id);
            $result->delete();
                return redirect()->route('module.index')->with('success', 'Module deleted successfully.');
        } catch (\Throwable $th) {
            Log::error("Error Deleting Module: " . $th->getMessage());
            return redirect()->route('module.index')->with('error', 'Module failed to delete');
        }
    }
}
