<?php

namespace App\Http\Controllers;

use App\Models\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\Admin\Role\Store;
use App\Http\Requests\Admin\Role\Update;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    /**
     * RoleController constructor
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('permission:show-role', ['only' => ['index']]);
        $this->middleware('permission:create-role', ['only' => ['create','store']]);
        $this->middleware('permission:edit-role', ['only' => ['edit','update']]);
        $this->middleware('permission:delete-role', ['only' => ['destroy']]);
    }

    /**
     * This function will return a view of all roles in the database.
     * @param $roleData
     * @return view('role.index', compact('roleData'))
     */
    public function index()
    {
        $roleData = Role::whereNotIn('name', ['root'])->whereIsFeatured(0)->withCount('users')->latest()->get();
            return view('role.index', compact('roleData'));
    }

    /**
     * This function will return a view of all permissions in the database to create a role.
     *
     * @return view('role.create', compact('permissionList'))
     */
    public function create()
    {
        $permissionList = Permissions::with(['module' => function ($query) {
                $query->whereIsActive(1)
                    ->orderBy('module_name', 'ASC');
            }])
            ->whereHas('module', function ($query) {
                $query->whereIsActive(1);
            })
            ->select('permissions.*', DB::raw('COUNT(module_id) OVER (PARTITION BY module_id) as module_count'))
            ->when(!auth()->user()->hasRole('root'), function ($query) {
                $query->whereHas('module', function ($q) {
                    $q->whereIsOnlyRoot(false);
                })->whereIsOnlyRoot(false);
            })
            ->orderByDesc('module_count')
            ->latest('permissions.created_at')
            ->get();

        return view('role.create', compact('permissionList'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\Admin\Role\Store  $request
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable
     */
    public function store(Store $request)
    {
        try {
            $userRole       = new Role();
            $userRole->name = $request->title;
            $userRole->save();
            foreach ($request->user_permission as $permission) {
                $result = Permission::whereIsFeatured(0)->find($permission);
                $userRole->givePermissionTo($result);
            }
                return redirect()->route('role.index')->with('success', __('Role successfully created.'));
        } catch (\Throwable $th) {
            Log::error("Error Creating Role: " . $th->getMessage());
                return redirect()->route('role.index')->with('error', 'Role creation failed. Please try again.');
        }
    }

    /**
     * Edit the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $permissionList = Permissions::with(['module' => function ($query) {
            $query->whereIsActive(1);
        }])
        ->whereHas('module', function ($query) {
            $query->whereIsActive(1);
        })
        ->select('permissions.*', DB::raw('COUNT(module_id) OVER (PARTITION BY module_id) as module_count'))
        ->when(!auth()->user()->hasRole('root'), function ($query) {
            $query->whereHas('module', function ($q) {
                $q->whereIsOnlyRoot(false);
            })->whereIsOnlyRoot(false);
        })
        ->orderByDesc('module_count')
        ->get();

        $role               = Role::whereNotIn('name', ['root'])->findOrFail($id);
        $assignPermission   = $role->permissions;
        $assignPermission   = $assignPermission->pluck('id')->toArray();
            return view('role.edit', compact('role', 'permissionList', 'assignPermission'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \App\Http\Requests\Admin\Role\Update  $request
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable
     */
    public function update(Update $request, $id)
    {
        try {
            $userRole       = Role::whereNotIn('name', ['root'])->findOrFail($id);
            $userRole->name = $request->title;
            $userRole->save();
            $userRole->syncPermissions($request->user_permission);
                return redirect()->route('role.index')->with('success', __('Role successfully updated.'));
        } catch (\Throwable $th) {
            Log::error("Error Updating Role: " . $th->getMessage());
            return redirect()->route('role.index')->with('error', 'Role update failed. Please try again.');
        }
    }

    /**
     * Delete the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable
     */
    public function destroy($id)
    {
        try {            
            $userRole = Role::whereNotIn('name', ['root'])->findOrFail($id);
            $userRole->delete();
                return redirect()->route('role.index')->with('success', 'Role successfully deleted.');
        } catch (\Throwable $th) {
            Log::error("Error Deleting Role: " . $th->getMessage());
            return redirect()->route('role.index')->with('error', 'Role deletion failed. Please try again.');
        }
    }
}
