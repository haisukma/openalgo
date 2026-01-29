@extends('layouts.app')

@section('page-title')
{{ __('Subscription Plan') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Subscription Plan') }}</li>
</ul>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            @can('create-subscription-plan')
                @if(!$plan)
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <a href="{{ route('subscription.plan.create') }}" class="btn btn-secondary">
                            {{ __('Subscription Plan') }}
                        </a>
                    </div>
                @endif
            @endcan
            <div class="card-body pt-0">
                <div class="dt-responsive table-responsive">
                    <table class="table table-hover advance-datatable">
                        <thead>
                            <tr>
                                <th>{{ __('Invoice') }}</th>
                                <th>{{ __('Subscription') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Price') }}</th>
                                <th>{{ __('Start Date') }}</th>
                                <th>{{ __('Expiry Date') }}</th>
                                <th>{{ __('Payment Date') }}</th>
                                <th>{{ __('Status Payment') }}</th>
                                @canany(['create-subscription-plan', 'change-subscription-plan'])
                                    <th>{{ __('Action') }}</th>
                                @endcanany
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($results as $result)
                                <tr>
                                    <td>{{ $result->payment->invoice_id ?? '-' }}</td>
                                    <td>{{ $result->plans->plan_name ?? '-' }}</td>
                                    <td>
                                        @if ($result->expiry_date >= today()->toDateString() && $result->status != 'Changed' && $result->payment->status === 'Paid')
                                            <span class="badge rounded-pill bg-success">Active</span>
                                        @elseif ($result->expiry_date >= today()->toDateString() && $result->status == 'Changed')
                                            <span class="badge rounded-pill bg-warning">Changed</span>
                                        @else
                                            <span class="badge rounded-pill bg-danger">Inactive</span>
                                        @endif
                                    </td>
                                    <td>{{ subscriptionPaymentSettings()['CURRENCY_SYMBOL'] }} {{ $result->payment->amount ?? '-' }}</td>
                                    <td>{{ $result->start_date ?? '-' }}</td>
                                    <td>{{ $result->expiry_date ?? '-' }}</td>
                                    <td>{{ $result->payment->payment_date ?? '-' }}</td>
                                    <td>{{ $result->payment->status ?? '-' }}</td>
                                    <td>
                                        @canany(['create-subscription-plan', 'change-subscription-plan'])
                                            @if ($result->payment->status === 'Unpaid' && $result->expiry_date >= today()->toDateString())
                                                <a href="{{ route('payment.subscription.pay', $result->payment->id) }}" class="btn btn-primary">
                                                    {{ __('Pay') }}
                                                </a>
                                            @elseif (($result->payment->status === 'Unpaid' || $result->payment->status === 'Paid') && $result->expiry_date < today()->toDateString() || $result->status == 'Changed')
                                                {{ __('-') }}
                                            @elseif ($result->payment->status === 'Paid' && $result->expiry_date >= today()->toDateString())
                                                <a href="{{ route('subscription.plan.change', $result->id) }}" class="btn btn-danger">
                                                    {{ __('Change') }}
                                                </a>
                                            @endif
                                        @endcanany
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
