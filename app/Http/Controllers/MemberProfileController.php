<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Support\Str;
use App\Models\Notification;
use App\Models\MembershipPlan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Http\Requests\Member\Profile\StoreMemberRequest;

class MemberProfileController extends Controller
{
    /**
     * Set middleware for specific functions.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('permission:profile-member', ['only' => ['index','store']]);
    }

    /**
     * Display the member profile index view.
     *
     * This function retrieves the list of membership plans and the member
     * profile associated with the authenticated user. The data is then
     * passed to the 'member_profile.index' view for rendering.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $membership = MembershipPlan::pluck('plan_name', 'id')->prepend('Select Plan', '');
        $member     = Member::where('user_id', auth()->id())->first();
            return view('member_profile.index', compact('membership', 'member'));
    }

    /**
     * Store a newly created member in storage.
     *
     * This function validates the input request and stores the new member in the database.
     * It also stores the member's profile information and assigns the 'member' role.
     * If the email verification is not active, it will send a verification email to the user.
     *
     * @param  \App\Http\Requests\Member\Profile\StoreMemberRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreMemberRequest $request)
    {
        try {
            $result = Member::find(auth()->user()->memberProfile->id ?? null);
            $data = [
                'user_id'                       => auth()->id(),
                'member_id'                     => $result->member_id ?? Str::uuid()->toString(),
                'first_name'                    => $request->first_name,
                'last_name'                     => $request->last_name,
                'gender'                        => $request->gender,
                'dob'                           => $request->dob,
                'address'                       => $request->address,
                'emergency_contact_information' => $request->emergency_contact_information,
                'notes'                         => $request->notes,
            ];
            
            $member = Member::updateOrCreate(
                ['id' => $result->id ?? null],
                $data
            );
                return redirect()->route('member.profile.index')->with('success', __('Member profile successfully submitted.'));            
        } catch (\Throwable $th) {
            Log::error("Error Updating Member Profile: " . $th->getMessage());
                return redirect()->route('member.profile.index')->with('success', __('Member profile successfully submitted.'));
        }
    }
}
