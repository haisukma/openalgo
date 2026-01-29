<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Member;
use Illuminate\Support\Str;
use App\Models\Notification;
use Illuminate\Http\Request;
use App\Models\HistorySuspension;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\MembershipSuspension;
use App\Http\Requests\Admin\Suspension\StoreSuspension;
use App\Http\Requests\Admin\Suspension\UpdateSuspension;

class MembershipSuspensionController extends Controller
{

    /**
     * Set middleware for specific functions.
     * The middleware is set only for the index, create, and store methods.
     * The middleware is set only for the edit and update methods.
     * The middleware is set only for the destroy method.
     */
    public function __construct()
    {
        $this->middleware('permission:show-suspension', ['only' => ['index','show']]);
        $this->middleware('permission:create-suspension', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-suspension', ['only' => ['edit','update']]);
        $this->middleware('permission:delete-suspension', ['only' => ['destroy']]);
    }

    /**
     * Show the list of membership suspensions
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $membershipSuspensions = MembershipSuspension::latest()->get();
            return view('membership_suspension.index', compact('membershipSuspensions'));
    }

    /**
     * Create a new membership suspension form
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $members = Member::with('user:id,name,email')
            ->select('id', 'first_name', 'last_name', 'user_id')
            ->get()
            ->mapWithKeys(function ($item) {
                $fullName = trim($item->first_name . ' ' . $item->last_name);
                $separator = !empty($fullName) ? ' | ' : '';
                $label = $fullName . $separator;
                if ($item->user) {
                    $label .= $item->user->name;
                }
                    return [$item->id => $label];
            });
        $members->prepend('Select Member', '');
        
        return view('membership_suspension.create', [
            'member' => $members
        ]);
    }

    /**
     * Store a newly created membership suspension in storage.
     *
     * @param  \App\Http\Requests\Admin\Suspension\StoreSuspension  $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreSuspension $request)
    {
        $existingSuspension = MembershipSuspension::where('member_id', $request->member_id)
            ->where(function ($query) {
                $query->where('status', 'Permanent')
                    ->orWhere(function ($q) {
                        $q->whereDate('start_date', '<=', Carbon::now()->toDateString())
                        ->whereDate('end_date', '>=', Carbon::now()->toDateString());
                    });
            })->first();

        if ($existingSuspension) {
            return redirect()->route('membership-suspension.index')->with('error', 'Member is still under suspension.');
        }

        DB::beginTransaction();
        try {
            $membershipSuspension                   = new MembershipSuspension();
            $membershipSuspension->suspension_id    = Str::uuid();
            $membershipSuspension->member_id        = $request->member_id;
            $membershipSuspension->reason           = $request->reason;
            $membershipSuspension->start_date       = $request->start_date;
            $membershipSuspension->end_date         = $request->end_date;
            $membershipSuspension->status           = $request->status;
            $membershipSuspension->save();
    
            HistorySuspension::create([
                'membership_suspension_id'  => $membershipSuspension->id,
                'member_id'                 => $request->member_id,
                'reason'                    => $request->reason,
                'start_date'                => $request->start_date,
                'end_date'                  => $request->end_date,
                'status'                    => $request->status,
                'action'                    => 'Created',
            ]);

            $module = 'membership_suspension';
            $notification = Notification::where('module', $module)->first();
            $setting = settings();
            $errorMessage = '';
    
            if (!empty($notification) && $notification->enabled_email == 1) {
                $notificationResponse = MessageReplace($notification, $membershipSuspension->id);
    
                $data['subject'] = $notificationResponse['subject'];
                $data['message'] = $notificationResponse['message'];
                $data['module'] = $module;
                $data['logo'] = $setting['company_logo'];
                $to =$membershipSuspension->members->email;
    
                $response = commonEmailSend($to, $data);
    
                if ($response['status'] == 'error') {
                    $errorMessage = $response['message'];
                }
            }
            DB::commit();
                return redirect()->route('membership-suspension.index')->with('success', __('Membership Suspension successfully created.'));
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error Creating Membership Suspension: " . $th->getMessage());
            return redirect()->route('membership-suspension.index')->with('error', __('An error occurred while creating the membership suspension. Please try again later.'));
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\MembershipSuspension  $membershipSuspension
     * @return \Illuminate\Http\Response
     */
    public function show(MembershipSuspension $membershipSuspension)
    {
        // code...
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\MembershipSuspension  $membershipSuspension
     * @return \Illuminate\Http\Response
     */
    public function edit(MembershipSuspension $membershipSuspension)
    {
        $member = Member::all()->mapWithKeys(function ($m) {
            return [$m->id => $m->first_name . ' ' . $m->last_name];
        });
            return view('membership_suspension.edit', compact('member', 'membershipSuspension'));
    }


    /**
     * Update the specified resource in storage.
     *
     * @param  \App\Http\Requests\Admin\Suspension\UpdateSuspension  $request
     * @param  \App\Models\MembershipSuspension  $membershipSuspension
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateSuspension $request, MembershipSuspension $membershipSuspension)
    {   
        DB::beginTransaction();
        try {
            $membershipSuspension->member_id    = $request->member_id;
            $membershipSuspension->reason       = $request->reason;
            $membershipSuspension->start_date   = $request->start_date;
            $membershipSuspension->end_date     = $request->end_date;
            $membershipSuspension->status       = $request->status;
            $membershipSuspension->save();

            HistorySuspension::create([
                'membership_suspension_id'  => $membershipSuspension->id,
                'member_id'                 => $request->member_id,
                'reason'                    => $request->reason,
                'start_date'                => $request->start_date,
                'end_date'                  => $request->end_date,
                'status'                    => $request->status,
                'action'                    => 'Updated',
            ]);
            DB::commit();
            Log::error("Error Updating Membership Suspension: " . $th->getMessage());
                return redirect()->route('membership-suspension.index')->with('success', __('Membership Suspension successfully updated.'));
        } catch (\Throwable $th) {
            return redirect()->route('membership-suspension.index')->with('error', __('An error occurred while updating the membership suspension. Please try again later.'));
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\MembershipSuspension  $membershipSuspension
     * @return \Illuminate\Http\Response
     */
    public function destroy(MembershipSuspension $membershipSuspension)
    {
        try {            
            $membershipSuspension->delete();
                return redirect()->route('membership-suspension.index')->with('success', __('Membership Suspension successfully deleted.'));
        } catch (\Throwable $th) {
            Log::error("Error Deleting Membership Suspension: " . $th->getMessage());
            return redirect()->route('membership-suspension.index')->with('error', __('An error occurred while deleting the membership suspension. Please try again later.'));
        }
    }
}
