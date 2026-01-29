@extends('layouts.app')

@section('page-title')
{{ __('Member Detail') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb mb-0">
    <li class="breadcrumb-item">
        <a href="{{ route('dashboard') }}">
            {{ __('Dashboard') }}
        </a>
    </li>
    <li class="breadcrumb-item">
        <a href="{{ route('member.admin.index') }}">{{ __('Account Member') }}</a>
    </li>
    <li class="breadcrumb-item active">
        {{ __('Details') }}
    </li>
</ul>
@endsection

@section('content')
<div class="row">
    <div class="col-sm-12">
        <div class="card">

            <div class="card-header d-flex justify-content-start align-items-center gap-2">
                <a href="{{ route('member.admin.index') }}" class="btn btn-sm btn-dark rounded">
                    <i data-feather="chevrons-left"></i>
                    {{ __('Back') }}
                </a>
            </div>

            <div class="card-body">
                <div class="row g-4">
                    <div class="col-lg-6 col-xxl-4">
                        <div class="card border">
                            <div class="card-header">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <img class="img-radius img-fluid wid-80" src="{{ !empty($record->profile) ? asset('storage/'.$record->profile) : asset(Storage::url('upload/profile/avatar.png')) }}" alt="User image" />
                                    </div>
                                    <div class="flex-grow-1 mx-3">
                                        <h5 class="mb-1">{{ $record->memberProfile?->first_name ?? '' }} {{ $record->memberProfile?->last_name ?? '' }}</h5>
                                        <h6 class="mb-0 text-secondary">{{ $record->memberProfile?->member_id }}</h6>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body px-2 pb-0">
                                <div class="list-group list-group-flush">
                                    <a class="list-group-item list-group-item-action">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <i class="material-icons-two-tone f-20">mail</i>
                                            </div>
                                            <div class="flex-grow-1 mx-3">
                                                <h5 class="m-0">{{ __('Email') }}</h5>
                                            </div>
                                            <div class="flex-shrink-0">
                                                <small>{{ $record->email ?? '' }}</small>
                                            </div>
                                        </div>
                                    </a>
                                    <a class="list-group-item list-group-item-action">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <i class="material-icons-two-tone f-20">phonelink_ring</i>
                                            </div>
                                            <div class="flex-grow-1 mx-3">
                                                <h5 class="m-0">{{ __('Phone') }}</h5>
                                            </div>
                                            <div class="flex-shrink-0">
                                                <small>{{ $record->phone_number ?? '' }}</small>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6 col-xxl-8">
                        <div class="card border">
                            <div class="card-header">
                                <h5>{{ __('Additional Detail') }}</h5>
                            </div>

                            <div class="card-body px-2 pb-0">
                                <div class="list-group list-group-flush">
                                    <a class="list-group-item list-group-item-action">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1 mx-3">
                                                <h5 class="m-0">{{ __('Date of Birth') }}</h5>
                                            </div>
                                            <div class="flex-shrink-0">
                                                <span>{{ dateFormat($record->memberProfile?->dob) ?? '' }}</span>
                                            </div>
                                        </div>
                                    </a>
                                    <a class="list-group-item list-group-item-action">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1 mx-3">
                                                <h5 class="m-0">{{ __('Gender') }}</h5>
                                            </div>
                                            <div class="flex-shrink-0">
                                                <span>{{ $record->memberProfile?->gender ?? '' }}</span>
                                            </div>
                                        </div>
                                    </a>
                                    <a class="list-group-item list-group-item-action">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1 mx-3">
                                                <h5 class="m-0">{{ __('Emergency Contact Information') }}</h5>
                                            </div>
                                            <div class="flex-shrink-0">
                                                <span>{{ $record->memberProfile?->emergency_contact_information ?? '' }}</span>
                                            </div>
                                        </div>
                                    </a>
                                    <a class="list-group-item list-group-item-action">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1 mx-3">
                                                <h5 class="m-0">{{ __('Notes') }}</h5>
                                            </div>
                                            <div class="flex-shrink-0">
                                                <span>{{ $record->memberProfile?->notes ?? '' }}</span>
                                            </div>
                                        </div>
                                    </a>
                                    <a class="list-group-item list-group-item-action">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1 mx-3">
                                                <h5 class="m-0">{{ __('Address') }}</h5>
                                            </div>
                                            <div class="flex-shrink-0">
                                                <span>{{ $record->memberProfile?->address ?? '' }}</span>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-12">
        <div class="card table-card">
            <div class="card-header d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
                <h5 class="mb-2 mb-sm-0">{{ __('Membership Plan Details') }}</h5>
                @can('create-plane-account')
                    @if(($record?->memberProfile?->memberships ?? collect())->count() === 0)
                        <a href="{{ route('member.admin.create.plane', ['user_id' => $record->user_id, 'member_id' => $record->memberProfile?->id]) }}" class="btn btn-secondary">
                            <i class="ti ti-circle-plus align-text-bottom"></i>
                            {{ __('Subscription Plan') }}
                        </a>
                    @endif
                @endcan
            </div>

            <div class="card-body pt-0">
                <div class="dt-responsive table-responsive">
                    <table class="table table-hover advance-datatable">
                        <thead>
                            <tr>
                                <th>{{ __('Plan Name') }}</th>
                                <th>{{ __('Duration') }}</th>
                                <th>{{ __('Price') }}</th>
                                <th>{{ __('Billing Frequency') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Start Date') }}</th>
                                <th>{{ __('Expiry Date') }}</th>
                                @canany(['plan-detail-account','change-plan-account','delete-plan-account'])
                                    <th>{{ __('Action') }}</th>
                                @endcanany
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($record?->memberProfile?->memberships ?? [] as $item)
                            <tr>
                                <td>{{ $item->plans?->plan_name ?? '' }}</td>
                                <td>{{ $item->plans?->duration ?? '' }}</td>
                                <td>{{ subscriptionPaymentSettings()['CURRENCY_SYMBOL'] }}{{ $item->plans?->price * $item->plans?->qty ?? '' }}</td>
                                <td>{{ $item->plans?->billing_frequency ?? '' }}</td>
                                <td>
                                    @if ($item->expiry_date >= today()->toDateString() && $item->status != 'Changed' && $item->payment->status === 'Paid')
                                    <span class="badge rounded-pill bg-success">Active</span>
                                    @elseif ($item->expiry_date >= today()->toDateString() && $item->status == 'Changed')
                                    <span class="badge rounded-pill bg-warning">Changed</span>
                                    @else
                                    <span class="badge rounded-pill bg-danger">Inactive</span>
                                    @endif
                                </td>
                                <td>{{ $item->start_date ?? '' }}</td>
                                <td>{{ $item->expiry_date ?? '' }}</td>
                                @canany(['plan-detail-account','change-plan-account','delete-plan-account'])
                                    <td>
                                        <form method="POST" action="{{ route('member.admin.destroy.plane', $item->id) }}" class="d-inline">
                                            @csrf
                                            @method('DELETE')

                                            @can('change-plan-account')
                                                @if ($item->expiry_date >= today()->toDateString()
                                                && $item->status != 'Changed'
                                                && $item->payment->status !== 'Expired')

                                                    <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Change Plan') }}" href="{{ route('member.admin.edit.plane', ['user_id' => $id, 'member_id' => $item->id]) }}" data-size="lg" data-title="{{ __('Edit membership plan') }}">
                                                        <i data-feather="rotate-cw"></i>
                                                    </a>
                                                @endif
                                            @endcan

                                            @can('delete-plan-account')
                                                <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Delete') }}" data-title="{{ __('Delete Permanently membership plan') }}">
                                                    <i data-feather="trash-2"></i>
                                                </a>
                                            @endcan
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

    <div class="col-sm-12">
        <div class="card table-card">
            <div class="card-header d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
                <h5 class="mb-2 mb-sm-0">{{ __('History Membership Suspensions') }}</h5>
            </div>

            <div class="card-body pt-0">
                <div class="dt-responsive table-responsive">
                    <table class="table table-hover advance-datatable">
                        <thead>
                            <tr>
                                <th>{{ __('Status Suspension') }}</th>
                                <th>{{ __('Start Date') }}</th>
                                <th>{{ __('End Date') }}</th>
                                <th>{{ __('Reason') }}</th>
                                <th>{{ __('Action') }}</th>
                                <th>{{ __('Created At') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($record?->memberProfile?->suspensions ?? [] as $item)
                                @foreach($item->histories as $history)
                                    <tr>
                                        <td>{{ $history->status }}</td>
                                        <td>{{ $history->start_date }}</td>
                                        <td>{{ $history->end_date }}</td>
                                        <td>{{ $history->reason }}</td>
                                        <td>{{ $history->action }}</td>
                                        <td>{{ $history->created_at }}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
