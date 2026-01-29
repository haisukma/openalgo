<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use App\Http\Requests\Admin\User\UserStoreRequest;
use App\Http\Requests\Admin\User\UserUpdateRequest;

class UserController extends Controller
{
    /**
     * Construct method to set middleware for specific functions.
     * The middleware is set only for the index, create, and store methods.
     * The middleware is set only for the detailFeature method.
     * The middleware is set only for the edit, update, detailFeatureEdit, and detailFeatureUpdate methods.
     * The middleware is set only for the destroy and detailFeatureDestroy methods.
     */
    public function __construct()
    {
        $this->middleware('permission:show-user', ['only' => ['index']]);
        $this->middleware('permission:create-user', ['only' => ['create','store']]);
        $this->middleware('permission:edit-user', ['only' => ['edit','update']]);
        $this->middleware('permission:delete-user', ['only' => ['destroy']]);
    }

    /**
     * Returns a list of users with the latest created_at date.

    *
    * If the user is a root, it returns a list of users that are not 'member'
    * Otherwise, it returns a list of users that are not 'root' and 'member'
    *
    * @return \Illuminate\Contracts\PaginationLengthAware
    */
    public function index()
    {
        if (\Auth::user()->hasRole('root')) {
            $users = User::whereNotIn('type', ['member'])
                            ->latest()
                            ->get();
                return view('user.index', compact('users'));
        } else {
            $users = User::whereNotIn('type', ['member', 'root'])
                            ->latest()
                            ->get();
                return view('user.index', compact('users'));
        }
    }


    /**
     * Returns a view with a list of available roles that are not 'root' or 'member'
     *
     * The view is 'user.create' and the list of roles is passed through the 'userRoles' variable
     * 
     * @return \Illuminate\Contracts\View\Factory
     */
    public function create()
    {
        $userRoles     = Role::whereNotIn('name', ['root','member'])->select('id', 'name')
                        ->get()
                        ->mapWithKeys(function ($item) {
                            return [$item->id => $item->name];
                        });
        $userRoles->prepend('Select Roles', '');
            return view('user.create', compact('userRoles'));
    }


    /**
     * Store a newly created user in storage.
     *
     * This function validates the input request and stores the new user in the database.
     * It also stores the user's profile information and assigns the 'member' role.
     * If the email verification is not active, it will send a verification email to the user.
     *
     * @param  \App\Http\Requests\Admin\User\UserStoreRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(UserStoreRequest $request)
    {
        try {
                $role = Role::find($request->role);

                $user                       = new User();
                $user->name                 = $request->name;
                $user->email                = $request->email;
                $user->password             = Hash::make($request->password);
                $user->type                 = $role->name;
                $user->lang                 = 'english';
                $user->email_verified_at    = Carbon::now()->format('Y-m-d H:i:s');
                $user->is_active            = 1;
                $user->parent_id            = 1;

                    if (!empty($request->phone_number)) {
                        $user->phone_number = $request->phone_number;
                    }
                        $user->save();
                            if ($role) {
                                $user->assignRole($role->name);
                            }
                                if ($request->hasFile('profile')) {
                                    $file       = $request->file('profile');
                                    $filename   = Str::uuid() . '.' . $file->getClientOriginalExtension();
                                    $path       = $file->storeAs('upload/profile', $filename, 'public');
                                    $user->profile = $path;
                                    $user->save();
                                } else {
                                    $user->profile = 'avatar.png';
                                    $user->save();
                                }
            return redirect()->route('users.index')->with('success', 'User created successfully.');
        } catch (\Throwable $th) {
            Log::error("Error in user store: " . $th->getMessage());
                return redirect()->route('users.index')->with('error', 'User failed to create.');
        }
    }

    /**
     * Edit user.
     *
     * This function retrieves the user with the given ID and gets the available roles excluding 'root' and 'member'.
     * It then maps the roles with their IDs as keys and names as values.
     * Finally, it returns a view with the user and roles.
     *
     * @param int $id The ID of the user to edit.
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        $user          = auth()->user()->hasRole('root') ? User::whereNotIn('type', ['member'])->whereUserId($id)->firstOrFail() : User::whereNotIn('type', ['root', 'member'])->whereUserId($id)->firstOrFail();
        $userRoles     = Role::whereNotIn('name', ['root','member'])->whereIsFeatured(0)->select('id', 'name')
                        ->get()
                        ->mapWithKeys(function ($item) {
                            return [$item->id => $item->name];
                        });
        $userRoles->prepend('Select Roles', '');
            return view('user.edit', compact('user', 'userRoles'));
    }


    /**
     * Update the specified user in storage.
     *
     * This function updates the user with the given ID and the given request data.
     * It then checks if the user has a profile and if the profile is not 'avatar.png', it deletes the profile.
     * It then stores the new profile in the 'public' disk and saves the user.
     * Finally, it redirects to the users index with a success message.
     *
     * @param  \App\Http\Requests\UserUpdateRequest  $request
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable
     */
    public function update(UserUpdateRequest $request, $id)
    {
        try {
            $role = Role::find($request->role);
            $user = auth()->user()->hasRole('root') ? User::whereNotIn('type', ['member'])->whereUserId($id)->firstOrFail() : User::whereNotIn('type', ['root', 'member'])->whereUserId($id)->firstOrFail();

            $user->name  = $request->name;
            $user->email = $request->email;
            $user->type  = $role ? $role->name : $user->type;
            $user->lang  = 'english';
            $user->is_active = 1;

                if (!empty($request->password)) {
                    $user->password = Hash::make($request->password);
                }
                    if (!empty($request->phone_number)) {
                        $user->phone_number = $request->phone_number;
                    } else {
                        $user->phone_number = null;
                    }
                        $user->save();
                            if ($role || $request->has('role')) {
                                $user->syncRoles([$role->name]);
                            }

            if ($request->hasFile('profile')) {
                if ($user->profile && $user->profile !== 'avatar.png') {
                    Storage::disk('public')->delete($user->profile);
                }

                $file       = $request->file('profile');
                $filename   = Str::uuid() . '.' . $file->getClientOriginalExtension();
                $path       = $file->storeAs('upload/profile', $filename, 'public');

                $user->profile = $path;
                $user->save();
            }
                return redirect()->route('users.index')->with('success', 'User updated successfully.');
        } catch (\Throwable $th) {
            Log::error("Error in user update: " . $th->getMessage());
            return redirect()->route('users.index')->with('error', 'User failed to update.');
        }
    }

    /**
     * Delete the specified user from storage.
     *
     * This function attempts to delete the user identified by the given ID.
     * If the deletion is successful, it redirects to the user index with a success message.
     * In case of an error, it redirects with an error message.
     *
     * @param int $id The ID of the user to be deleted.
     *
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable
     */
    public function destroy($id)
    {
        try {            
            $user = User::whereNotIn('type', ['root', 'member'])->whereUserId($id)->firstOrFail();
            $user->delete();
                return redirect()->route('users.index')->with('success', __('User successfully deleted.'));
        } catch (\Throwable $th) {
            Log::error("Error deleting user: " . $th->getMessage());
            return redirect()->route('users.index')->with('error', 'User deletion failed. Please try again.');
        }
    }
}
