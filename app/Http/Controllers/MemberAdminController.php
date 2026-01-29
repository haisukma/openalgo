<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Stripe\Stripe;
use App\Models\User;
use App\Models\Membership;
use Illuminate\Support\Str;
use App\Models\Notification;
use App\Models\StripPayment;
use Illuminate\Http\Request;
use Stripe\Checkout\Session;
use App\Models\MembershipPlan;
use App\Models\MembershipPayment;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FAQRCode\Google2FA;
use App\Http\Requests\Member\SubscriptionPlan\Store;
use App\Http\Requests\Admin\Member\StoreMemberRequest;
use App\Http\Requests\Admin\Member\UpdateMemberRequest;
use App\Http\Requests\Admin\Member\UpdateMemberProfileRequest;

class MemberAdminController extends Controller
{
    /**
     * Constructs middleware for permission "show-account".
     */
    public function __construct()
    {
        $this->middleware('permission:show-account',        ['only'     => ['account']]);
        $this->middleware('permission:detail-account',      ['only'     => ['accountView']]);
        $this->middleware('permission:profile-account',     ['only'     => ['accountProfile', 'accountProfileUpdate']]);
        $this->middleware('permission:create-account',      ['only'     => ['accountCreate','accountStore']]);
        $this->middleware('permission:edit-account',        ['only'     => ['accountEdit','accountUpdate']]);
        $this->middleware('permission:delete-account',      ['only'     => ['accountDestroy']]);
        $this->middleware('permission:create-plane-account',['only'     => ['createPlaneByAdmin','StorePlaneByAdmin']]);
        $this->middleware('permission:plan-detail-account', ['only'     => ['showPlane']]);
        $this->middleware('permission:change-plan-account', ['only'     => ['editPlane','updatePlane']]);
        $this->middleware('permission:delete-plan-account', ['only'     => ['destroyPlane']]);
    }

    /**
     * Show the list of members.
     *
     * This function will display the list of all members.
     * Each member will be shown with his/her name, email, plan name and expire date of the plan.
     *
     * @return \Illuminate\Http\Response
     */
    public function account()
    {
        $members = User::whereIn('type', ['member'])
                    ->latest()
                    ->get();
            return view('member.admin.account',compact('members'));
    }

    /**
     * Display the form for creating a new member account.
     *
     * This function returns the view for creating a new member account.
     * The view provides a form for inputting necessary details for account creation.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function accountCreate()
    {
        return view('member.admin.create-account');
    }

    /**
     * Store a newly created member in storage.
     *
     * This function validates the input request and stores the new member in the database.
     * It also stores the member's profile information and assigns the 'member' role.
     * If the email verification is not active, it will send a verification email to the user.
     *
     * @param  \App\Http\Requests\Admin\Member\StoreMemberRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function accountStore(StoreMemberRequest $request)
    {
        DB::beginTransaction();
        try {
            $memberRole = Role::findByName('Free');
            if ($request->hasFile('profile')) {
                $file = $request->file('profile');
                $profilePath = $file->store('profile_member', 'public');
            }

            $google2fa  = new Google2FA();
            $secret     = $google2fa->generateSecretKey();

            $member =User::create([
                'name'                      => $request->member_name,
                'email'                     => $request->member_email,
                'password'                  => Hash::make($request->member_password),
                'phone_number'              => $request->phone_number,
                'type'                      => 'member',
                'lang'                      => 'english',
                'email_verified_at'         => $request->email_verified_at === 'active' ? Carbon::now()->format('Y-m-d H:i:s') : null,
                'profile'                   => $request->hasFile('profile') ? $profilePath : null,
                'subscription'              => '0',
                'subscription_expire_date'  => Carbon::now()->addYear()->format('Y-m-d'),
                'twofa_secret'              => $secret
            ]);
                $member->memberProfile()->create([
                    'user_id'                       => $member->id,
                    'member_id'                     => Str::uuid()->toString(),
                    'first_name'                    => $request->first_name,
                    'last_name'                     => $request->last_name ?? '',
                    'gender'                        => $request->gender,
                    'dob'                           => $request->dob,  
                    'emergency_contact_information' => $request->emergency_contact_information,
                    'address'                       => $request->address,
                    'notes'                         => $request->notes,                
                ]);
                    $member->assignRole($memberRole);
            
            if (!$request->has('email_verified_at')) {

                $module     = 'member_create';
                $setting    = settings();
                $data       = [
                    'subject'   => 'New User Created',
                    'module'    => $module,
                    'password'  => $request->member_password,
                    'name'      => $request->first_name,
                    'email'     => $request->member_email,
                    'url'       => env('APP_URL'),
                ];
                    $to = $member->email;
                    commonEmailSend($to, $data);

                $token  = sha1($member->email);
                $url    = route('email-verification', $token);
                    $member->email_verification_token = $token;
                    $member->save();
                        $data = [
                            'module'    => 'email_verification',
                            'subject'   => 'Email Verification',
                            'email'     => $member->email,
                            'name'      => $member->name,
                            'url'       => $url,
                        ];
                            $to = $member->email;
                            $response = sendEmailVerification($to, $data);
            }
            DB::commit();
                return redirect()->route('member.admin.index')->with('success', __('Member created successfully!'));
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error Creating Member: " . $th->getMessage());
                return redirect()->route('member.admin.index')->with('error', __('Failed to create member account. Please try again.'));
        }
    }

    /**
     * Display the form for editing a member account.
     *
     * This function retrieves the member record by user ID and returns the
     * view for editing the member account details.
     *
     * @param  int  $id  The ID of the member to edit.
     * @return \Illuminate\Contracts\View\View
     */
    public function accountEdit($id)
    {
        $record = User::byUserId($id)->firstOrFail();
            return view('member.admin.edit-account',compact('record','id'));
    }

    /**
     * Update the specified member in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function accountUpdate(UpdateMemberRequest $request, $id)
    {
        DB::beginTransaction();
        try {
            $member = User::byUserId($id)->firstOrFail();
            if ($request->hasFile('profile')) {
                $file = $request->file('profile');
                $profilePath = $file->store('profile_member', 'public');
                $member->profile = $profilePath;
            }

            $member->name             = $request->member_name;
            $member->email            = $request->member_email;
            $member->phone_number     = $request->phone_number;

            if (!empty($request->member_password)) {
                $member->password = Hash::make($request->member_password);
            }

            $member->email_verified_at = $request->email_verified_at === 'active'
                ? Carbon::now()->format('Y-m-d H:i:s')
                : null;

            $member->save();

            if (!$request->has('email_verified_at')) {
                $member->sendEmailVerificationNotification();

                $module         = 'user_create';
                $notification   = Notification::where('module', $module)->first();
                $setting        = settings();
                $errorMessage   = '';

                if (!empty($notification) && $notification->enabled_email == 1) {
                    $notification_response = MessageReplace($notification, $member->id);

                    $data = [
                        'subject'  => $notification_response['subject'],
                        'message'  => $notification_response['message'],
                        'module'   => $module,
                        'password' => $request->member_password,
                        'logo'     => $setting['company_logo'],
                    ];

                    $to = $member->email;

                    $response = commonEmailSend($to, $data);
                    if ($response['status'] === 'error') {
                        $errorMessage = '<br><span class="text-danger">' . $response['message'] . '</span>';
                    }
                }
            }
            DB::commit();
                return redirect()->route('member.admin.index')->with('success', __('Member updated successfully!'));
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error Updating Member: " . $th->getMessage());
                return redirect()->route('member.admin.index')->with('error', __('Failed to update member account. Please try again.'));
        }
    }

    /**
     * Display the form for editing a member's profile.
     *
     * This function retrieves the member's record and available membership plans,
     * then returns the view for editing the member's profile details.
     *
     * @param  int  $id  The ID of the member whose profile is to be edited.
     * @return \Illuminate\Contracts\View\View
     */
    public function accountProfile($id)
    {
        $record     = User::byUserId($id)->firstOrFail();
        $membership = MembershipPlan::whereIsFree(0)->orderBy('plan_order', 'asc')
                        ->get()
                        ->mapWithKeys(function ($item) {
                            return [$item->id => $item->plan_name . ' - ' . subscriptionPaymentSettings()['CURRENCY_SYMBOL'] . $item->price * $item->qty . " / $item->qty $item->duration"];
                        })->prepend('Select Plan', '');

            return view('member.admin.edit-profile', compact('membership', 'record', 'id'));
    }

    /**
     * Update the specified member's profile in storage.
     *
     * This function retrieves the member's profile by user ID and updates it with
     * the provided data from the request. If the update is successful, it redirects
     * to the member admin index with a success message. Otherwise, it redirects
     * with an error message.
     *
     * @param  \App\Http\Requests\Admin\Member\UpdateMemberProfileRequest  $request
     * @param  int  $id  The ID of the member whose profile is to be updated.
     * @return \Illuminate\Http\Response
     */
    public function accountProfileUpdate(UpdateMemberProfileRequest $request, $id)
    {
        try {
            $user = User::byUserId($id)->firstOrFail();
            $user->memberProfile()->updateOrCreate(['user_id' => $user->id],
                [
                    'first_name'                    => $request->first_name,
                    'last_name'                     => $request->last_name,
                    'gender'                        => $request->gender,
                    'dob'                           => $request->dob,
                    'address'                       => $request->address,
                    'emergency_contact_information' => $request->emergency_contact_information,
                    'notes'                         => $request->notes,
                ]
            );
                return redirect()->route('member.admin.index')->with('success', __('Member profile updated successfully!'));
        } catch (\Throwable $th) {
            Log::error("Error Updating Member Profile: " . $th->getMessage());
                return redirect()->route('member.admin.index')->with('error', __('Failed to update member profile. Please try again.'));
        }
    }

    /**
     * Display the specified member.
     *
     * This function retrieves the member by user ID, with eager loading of the
     * member's profile and membership plans. It then returns the view for showing
     * the member's details.
     *
     * @param  int  $id  The ID of the member to show.
     * @return \Illuminate\Contracts\View\View
     */
    public function accountView($id)
    {
        $record = User::with([
            'memberProfile.memberships.plans',
            'memberProfile.suspensions.histories'
        ])
        ->byUserId($id)
        ->firstOrFail();
            return view('member.admin.show', compact('id', 'record'));
    }

    /**
     * Remove the specified member from storage.
     *
     * This function attempts to delete the member identified by the given user ID.
     * If the deletion is successful, it redirects to the member admin index with a success message.
     * In case of an error, it redirects with an error message.
     *
     * @param  int  $id  The ID of the member to be deleted.
     * @return \Illuminate\Http\Response
     */
    public function accountDestroy($id)
    {
        try {            
            User::byUserId($id)->delete();
                return redirect()->route('member.admin.index')->with('success', __('Member deleted successfully!'));
        } catch (\Throwable $th) {
            Log::error("Error Deleting Member: " . $th->getMessage());
            return redirect()->route('member.admin.index')->with('error', __('Failed to delete member. Please try again.'));
        }
    }

    /**
     * Display the form for editing a member's membership plan.
     *
     * This function retrieves the member's membership by ID, with eager loading of the
     * member, and the available membership plans. It then returns the view for editing the
     * member's membership plan.
     *
     * @param  int  $user_id  The ID of the user whose membership plan is to be edited.
     * @param  int  $id  The ID of the member whose membership plan is to be edited.
     * @return \Illuminate\Contracts\View\View
     */
    public function editPlane($user_id, $id)
    {
        $membership = Membership::with('members')->findOrFail($id);
        $plans      = MembershipPlan::whereIsFree(0)->orderBy('plan_order', 'asc')
                        ->get()
                        ->mapWithKeys(function ($item) {
                            return [$item->id => $item->plan_name . ' - ' . subscriptionPaymentSettings()['CURRENCY_SYMBOL'] . $item->price * $item->qty . " / $item->qty $item->duration"];
                        })->prepend('Select Plan', '');
            return view('member.admin.edit-plan', compact('id', 'membership', 'plans','user_id'));
    }

    /**
     * Update the specified member's membership plan in storage.
     *
     * This function attempts to update a member's membership plan by first validating
     * the request data, then updating the current active membership status to 'Changed'.
     * It creates a new membership with the new plan as 'Inactive' and initiates an unpaid
     * payment request. It utilizes Stripe to create a payment session for the new plan.
     * The transaction is committed upon success or rolled back on failure.
     *
     * @param  \App\Http\Requests\Admin\Member\Store  $request  The incoming request.
     * @param  int  $user_id  The ID of the user whose membership plan is to be updated.
     * @param  int  $id  The ID of the member whose membership plan is to be updated.
     * @return \Illuminate\Http\Response
     */
    public function updatePlane(Store $request, $user_id, $id)
    {
        DB::beginTransaction();
        try {
            $request->validate([
                'plan_id' => 'required|exists:membership_plans,id',
            ]);
    
            $currentMembership = Membership::whereId($id)
                                        ->where('status', 'Active')
                                        ->latest()
                                        ->first();
            if ($currentMembership) {
                $currentMembership->update(['status' => 'Changed']);
            }
    
            Stripe::setApiKey(paymentSettings()['STRIPE_SECRET']);
            $newMembership = Membership::create([
                'member_id'         => $currentMembership->member_id,
                'plan_id'           => $request->plan_id,
                'change_by_admin '  => 1,
                'start_date'        => $request->start_date,
                'expiry_date'       => $request->expiry_date,
                'status'            => 'Inactive',
            ]);
    
            $payment = MembershipPayment::create([
                'membership_id'     => $newMembership->id,
                'plan_id'           => $request->plan_id,
                'payment_id'        => Str::uuid(),
                'transaction_id'    => Str::uuid(),
                'status'            => 'Unpaid',
                'amount'            => $newMembership->plans->price * $newMembership->plans->qty,
            ]);
    
            $session = Session::create([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => "Subscription Plan - " . $newMembership->plans->plan_name,
                        ],
                        'unit_amount' => ($newMembership->plans->price * $newMembership->plans->qty) * 100,
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'client_reference_id' => $payment->payment_id,
                'success_url' => route('payment.subscription.pay.success', $payment->id),
                'cancel_url' => route('subscription.plan.index'),
            ]);
    
            StripPayment::create([
                'membership_payment_id' => $payment->id,
                'stripe_session_id'     => $session->id,
                'status'                => $session->payment_status,
                'amount_total'          => $session->amount_total / 100,
                'currency'              => $session->currency,
                'checkout_url'          => $session->url,
                'stripe_created_at'     => Carbon::createFromTimestamp($session->created),
                'stripe_expires_at'     => Carbon::createFromTimestamp($session->expires_at),
            ]);
            DB::commit();
                return redirect()->route('member.admin.show', $user_id)->with('success', __('Membership plan updated successfully!'));
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error Updating Membership Plan: " . $th->getMessage());
                return redirect()->route('member.admin.show', $user_id)->with('error', __('Failed to update membership plan. Please try again.'));
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * This function attempts to delete a membership plan by ID, then redirects
     * to the member admin index route with a success message upon success or
     * an error message upon failure.
     *
     * @param  int  $id  The ID of the membership plan to be deleted.
     * @return \Illuminate\Http\Response
     */
    public function destroyPlane($id)
    {
        try {
            $membership = Membership::findOrFail($id);
            $membership->delete();
                return redirect()->route('member.admin.index')->with('success', __('Membership plan deleted successfully!'));
        } catch (\Throwable $th) {
            Log::error("Error Deleting Membership Plan: " . $th->getMessage());
            return redirect()->route('member.admin.index')->with('error', __('Failed to delete membership plan. Please try again.'));
        }
    }

    /**
     * Display the form for creating a membership plan for a member by the admin.
     *
     * This function returns the view for creating a membership plan for a member
     * by the admin. The view is passed the user ID and member ID as parameters,
     * which are used to pre-populate the form fields.
     *
     * @param  int  $id  The ID of the member for whom the membership plan is being created.
     * @param  int  $user_id  The ID of the user for whom the membership plan is being created.
     * @return \Illuminate\Contracts\View\View
     */
    public function createPlaneByAdmin($id, $user_id)
    {
        $membership = MembershipPlan::orderBy('plan_order', 'asc')
                        ->get()
                        ->mapWithKeys(function ($item) {
                            return [$item->id => $item->plan_name . ' - ' . subscriptionPaymentSettings()['CURRENCY_SYMBOL'] . $item->price * $item->qty . " / $item->qty $item->duration"];
                        })->prepend('Select Plan', '');
        return view('member.admin.create-plan',compact('id', 'user_id', 'membership'));
    }

    /**
     * Store a new membership plan for a member by the admin.
     *
     * This function stores a new membership plan for a member by the admin.
     * The request data is validated using the Store request class.
     * The membership plan is created as inactive and a payment request is created.
     * The payment request is created using the stripe checkout session.
     * The stripe session is created and the payment request is saved with the stripe session id.
     * The response is redirected to the member admin index route with a success message.
     * If an error occurs while creating the membership plan, the response is redirected to the member admin index route with an error message.
     *
     * @param Store $request The incoming request containing the membership plan details.
     * @param int $member_id The ID of the member for whom the membership plan is being created.
     * @param int $user_id The ID of the user for whom the membership plan is being created.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function StorePlaneByAdmin(Store $request, $member_id, $user_id)
    {
        DB::beginTransaction();
        try {
            $planFree       = MembershipPlan::select('id')->where('id', $request->plan_id)->whereIsFree(1)->first();
            $newMembership  = Membership::create([
                'member_id'         => $member_id,
                'plan_id'           => $request->plan_id,
                'change_by_admin '  => 1,
                'start_date'        => $request->start_date,
                'expiry_date'       => $request->expiry_date,
                'status'            => !empty($planFree) ? 'Active' : 'Inactive',
            ]);
            
            $payment = MembershipPayment::create([
                'membership_id'     => $newMembership->id,
                'plan_id'           => $request->plan_id,
                'payment_id'        => Str::uuid(),
                'transaction_id'    => Str::uuid(),
                'status'            => !empty($planFree) ? 'Paid' : 'Unpaid',
                'amount'            => $newMembership->plans->price * $newMembership->plans->qty,
            ]);
            
            if (!$planFree) {
                Stripe::setApiKey(paymentSettings()['STRIPE_SECRET']);
                $session = Session::create([
                    'payment_method_types' => ['card'],
                    'line_items' => [[
                        'price_data' => [
                            'currency' => 'usd',
                            'product_data' => [
                                'name' => "Subscription Plan - " . $newMembership->plans->plan_name,
                            ],
                            'unit_amount' => ($newMembership->plans->price * $newMembership->plans->qty) * 100,
                        ],
                        'quantity' => 1,
                    ]],
                    'mode' => 'payment',
                    'client_reference_id' => $payment->payment_id,
                    'success_url' => route('payment.subscription.pay.success', $payment->id),
                    'cancel_url' => route('subscription.plan.index'),
                ]);
        
                StripPayment::create([
                    'membership_payment_id' => $payment->id,
                    'stripe_session_id'     => $session->id,
                    'status'                => $session->payment_status,
                    'amount_total'          => $session->amount_total / 100,
                    'currency'              => $session->currency,
                    'checkout_url'          => $session->url,
                    'stripe_created_at'     => Carbon::createFromTimestamp($session->created),
                    'stripe_expires_at'     => Carbon::createFromTimestamp($session->expires_at),
                ]);
            }
            DB::commit();
                return redirect()->route('member.admin.show', $user_id)->with('success', __('Membership plan created successfully!'));
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error Creating Membership Plan by Admin: " . $th->getMessage());
                return redirect()->route('member.admin.show', $user_id)->with('error', __('Failed to created membership plan. Please try again.'));
        }
    }
}
