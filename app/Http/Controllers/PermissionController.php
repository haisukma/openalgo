<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\Permissions;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Permission;
use App\Http\Requests\Admin\Permission\Store;
use App\Http\Requests\Admin\Permission\Update;

class PermissionController extends Controller
{
    /**
     * Set middleware for specific functions.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('permission:show-permission', ['only' => ['index']]);
        $this->middleware('permission:create-permission', ['only' => ['create','store']]);
        $this->middleware('permission:edit-permission', ['only' => ['edit','update']]);
        $this->middleware('permission:delete-permission', ['only' => ['destroy']]);
    }

    /**
     * Get all permissions
     * 
     * @return \Illuminate\Contracts\View\View
     */
    public function index()
    {
        $permissionData = Permissions::whereIsFeatured(0)
            ->with(['module' => function ($query) {
                $query->orderBy('module_name', 'ASC');
            }])
            ->when(!auth()->user()->hasRole('root'), function ($query) {
                $query->whereHas('module', function ($moduleQuery) {
                    $moduleQuery->where('is_only_root', false);
                })->where('is_only_root', false);
            })
            ->latest()
            ->get();

        return view('user_permission.index', compact('permissionData'));
    }

    /**
     * Create new permission
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function create()
    {
        $userRoles      = auth()->user()->hasRole('root') ? Role::whereIsFeatured(0)->latest()->pluck('name', 'id') : Role::whereIsFeatured(0)->whereNotIn('name', ['root', 'member'])->latest()->pluck('name', 'id');
        $modulesQuery   = Module::whereIsFeatured(0)->select('id', 'module_name');

        if (!auth()->user()->hasRole('root')) {
            $modulesQuery->whereIsOnlyRoot(0);
        }
            $modules = $modulesQuery->latest()->pluck('module_name', 'id')->prepend('Select Module', '');
                return view('user_permission.create', compact('userRoles', 'modules'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\Admin\Permission\Store  $request
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable
     */
    public function store(Store $request)
    {
        DB::beginTransaction();
        try {
            $permissions = explode(',', $request->title);
            $rootRole = Role::where('name', 'root')->first();

            foreach ($permissions as $permission) {
                $userPermission                 = new Permission();
                $userPermission->module_id      = $request->module_id;
                $userPermission->permission     = ucwords(str_replace('-', ' ', $permission));
                $userPermission->name           = Str::slug($permission);
                $userPermission->is_featured    = 0;
                $userPermission->is_only_root   = $request->has('is_only_root') ? 1 : 0;
                $userPermission->save();

                $rolesFromRequest = $request->input('user_roles', []);
                if ($rootRole && auth()->user()->type !== 'root' && !in_array($rootRole->id, $rolesFromRequest)) {
                    $rolesFromRequest[] = $rootRole->id;
                }
                
                foreach ($rolesFromRequest as $roleId) {
                    $role = Role::find($roleId);
                    if ($role) {
                        $role->givePermissionTo($userPermission);
                    }
                }
            }
            DB::commit();
                return redirect()->route('permission.index')->with('success', 'Permission successfully created.');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error while creating permission: " . $th->getMessage());
                return redirect()->route('permission.index')->with('error', 'Permission failed to create.');
        }
    }

    /**
     * Edit the specified permission.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $permission = Permissions::whereIsFeatured(0)
                                ->with('module')
                                ->when(!auth()->user()->hasRole('root'), function ($query) {
                                    $query->whereHas('module', function ($moduleQuery) {
                                        $moduleQuery->where('is_only_root', false);
                                    })->where('is_only_root', false);
                                })
                                ->findOrFail($id);
        $userRoles      = auth()->user()->hasRole('root') ? Role::whereIsFeatured(0)->latest()->pluck('name', 'id') : Role::whereIsFeatured(0)->whereNotIn('name', ['root', 'member'])->latest()->pluck('name', 'id');
        $assignRoles    = $permission->roles;
        $assignRoles    = $assignRoles->pluck('id')->toArray();
        
        $modulesQuery = Module::select('id', 'module_name');
        if (!auth()->user()->hasRole('root')) {
            $modulesQuery->whereIsOnlyRoot(0);
        }
            $modules = $modulesQuery->latest()->pluck('module_name', 'id')->prepend('Select Module', '');
                return view('user_permission.edit', compact('permission','userRoles','assignRoles','id','modules'));
    }

    /**
     * Update the specified permission in storage.
     *
     * This function updates the permission with the given ID based on the request data.
     * If the request contains a title, it updates the permission name.
     * If the request contains a module_id, it updates the permission module_id.
     * It then syncs the permission roles based on the user_roles input.
     * If the permission is successfully updated, it redirects to the permission.index route with a success message.
     * If the permission fails to update, it redirects back to the previous page with an error message.
     * @throws \Throwable
     */
    public function update(Update $request, $id)
    {
        DB::beginTransaction();
        try {
            $permission = auth()->user()->hasRole('root') ? Permission::findOrFail($id) : Permission::whereIsOnlyRoot(0)->whereIsFeatured(0)->findOrFail($id);
            if ($request->filled('title')) {
                $permission->permission         = ucwords(str_replace('-', ' ', $request->title));
                $permission->name               = Str::slug($request->title);
                $permission->module_id          = $request->module_id;
                $permission->is_only_root   = $request->has('is_only_root') ? 1 : 0;
                $permission->save();
            }

                $roles = $request->input('user_roles', []);
                $rootRole = Role::where('name', 'root')->first();
                if ($rootRole && auth()->user()->type !== 'root') {
                    $isRootHasPermission = $permission->roles->contains($rootRole->id);
                    if ($isRootHasPermission && !in_array($rootRole->id, $roles)) {
                        $roles[] = $rootRole->id;
                    }
                }
                    $permission->roles()->sync($roles);
                    DB::commit();
                        return redirect()->route('permission.index')->with('success', 'Permission successfully updated.');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error while updating permission: " . $th->getMessage());
            return redirect()->back()->with('error', 'Permission failed to update.');
        }
    }

    /**
     * Delete the specified permission.
     *
     * This function deletes the permission with the given ID.
     * If the permission is successfully deleted, it redirects back to the previous page with a success message.
     * If the permission fails to delete, it redirects back to the previous page with an error message.
     *
     * @param int $id The ID of the permission to delete.
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable
     */
    public function destroy($id)
    {
        try {
            $permission         = auth()->user()->hasRole('root') ? Permission::findOrFail($id) : Permission::whereIsOnlyRoot(0)->whereIsFeatured(0)
                                            ->with('roles')
                                            ->findOrFail($id);
                
            $isAttachedToRoot   = $permission->roles()->where('name', 'root')->exists();
                if (!auth()->user()->hasRole('root') && $isAttachedToRoot) {
                    return redirect()
                        ->back()
                        ->with('error', 'You are not allowed to delete a permission attached to the root role.');
                }
                    $permission->delete();
                        return redirect()->back()->with('success', 'Permission successfully deleted.');
        } catch (\Throwable $th) {
            Log::error("Error while deleting permission: " . $th->getMessage());
                return redirect()->back()->with('error', 'Permission failed to delete.');
        }
    }
}
