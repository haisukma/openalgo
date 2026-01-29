@extends('layouts.app')

@section('page-title')
{{ __('Member Account List') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Member Account') }}</li>
</ul>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            @can('create-account')
                <div class="card-header d-flex justify-content-end align-items-center">
                    <a href="{{ route('member.admin.create') }}" class="btn btn-secondary">
                        <i class="ti ti-circle-plus align-text-bottom"></i>
                        {{ __('New Account') }}
                    </a>
                </div>
            @endcan
            <div class="card-body">
                <div class="row">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable">
                            <thead>
                                <tr>
                                    <th width="5%">{{ __('#') }}</th>
                                    <th>{{ __('Member Profile') }}</th>
                                    <th>{{ __('Email Member') }}</th>
                                    <th>{{ __('Type') }}</th>
                                    <th>{{ __('Subscription') }}</th>
                                    <th>{{ __('Last Login') }}</th>
                                    <th>{{ __('Last Activity') }}</th>
                                    <th>{{ __('Last Update') }}</th>
                                    <th>{{ __('Activity') }}</th>
                                    @canany('detail-account', 'edit-account', 'delete-account', 'profile-account')
                                        <th>{{ __('Action') }}</th>
                                    @endcanany
                                </tr>
                            </thead>
                            <tbody>
                                @php $loopIndex = 1; @endphp
                                @foreach ($members as $user)
                                <tr>
                                    <td>{{ $loopIndex++ }}</td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0 wid-40">
                                                <img class="img-radius img-fluid wid-40" src="{{ !empty($user->profile) ? asset('storage/'.$user->profile) : asset('assets/images/dummy/avatar.png') }}" alt="User image">
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <h5 class="mb-1">
                                                    {{ $user->memberProfile?->first_name }} {{ $user->memberProfile?->last_name }}

                                                </h5>
                                                <p class="text-muted f-12 mb-0">
                                                    {{ $user?->name }}
                                                </p>
                                                <p class="text-muted f-12 mb-0">
                                                    {{ $user?->phone_number}}
                                                </p>
                                            </div>
                                        </div>

                                    </td>

                                    <td>
                                        {{ $user->email }}
                                    </td>
                                    <td>
                                        {{ ucfirst($user->type) }}
                                    </td>
                                    <td>
                                        @php
                                            $activeMembership = $user->memberProfile?->activeMemberships?->first();
                                            $planName = $activeMembership?->plans?->plan_name;
                                        @endphp

                                        @if ($planName)    
                                            <div class="flex-grow-1 ms-3">
                                                <h5 class="mb-1">
                                                    {{ $planName }}
                                                </h5>
                                                <p class="text-muted f-12 mb-0">
                                                    <span class="badge bg-success">{{ $activeMembership?->expiry_date }}</span>
                                                </p>
                                            </div>
                                        @else
                                            <div class="flex-grow-1 ms-3">
                                                <span class="badge bg-danger">Inactive {{ $activeMembership?->expiry_date }}</span>
                                            </div> 
                                        @endif
                                    </td>
                                    <td>
                                        {{ $user->activity?->formatted_last_login }}
                                    </td>
                                    <td>
                                        {{ $user->activity?->formatted_last_activity }}
                                    </td>
                                    <td>
                                        {{ $user->formatted_last_updated }}
                                    </td>
                                    <td>
                                        {{ $user->activity?->activity_status }}
                                    </td>
                                    @canany('detail-account','edit-account','delete-account','profile-account')
                                        <td>
                                            <form action="{{ route('member.admin.destroy', $user->user_id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <div class="cart-action">

                                                    @can('detail-account')
                                                        <a class="avtar avtar-xs btn-link-secondary text-info"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('View Account') }}"
                                                            href="{{ route('member.admin.show', $user->user_id) }}"
                                                            data-title="{{ __('View Account') }}">
                                                            <i data-feather="info"></i>
                                                        </a>                                                    
                                                    @endcan

                                                    @can('edit-account')
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Edit Account Member') }}"
                                                            href="{{ route('member.admin.edit', $user->user_id) }}"
                                                            data-title="{{ __('Edit Member') }}">
                                                            <i data-feather="edit"></i>
                                                        </a>
                                                    @endcan

                                                    @can('profile-account')
                                                        <a class="avtar avtar-xs btn-link-secondary text-primary"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Edit Profile Member') }}"
                                                            href="{{ route('member.admin.profile', $user->user_id) }}"
                                                            data-title="{{ __('Profile Member') }}">
                                                            <i data-feather="user-check"></i>
                                                        </a>
                                                    @endcan

                                                    @can('delete-account')
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                            data-dialog-title="Delete Permanently {{ $user->memberProfile?->first_name }}"
                                                            data-dialog-text="This record cannot be restored after delete. Do you want to confirm?"
                                                            data-title="{{ __('Delete Permanently membership plan') }}">
                                                            <i data-feather="trash-2"></i>
                                                        </a>
                                                    @endcan
                                                </div>
                                            </form>
                                        </td>
                                    @endcanany
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
