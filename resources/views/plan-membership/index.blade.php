@extends('layouts.app')

@section('page-title')
    {{ __('Plan Membership') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Plan Membership') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-end justify-content-end">
                        @can('create-plan-membership')
                            <div class="col-auto">
                                <a href="{{ route('admin.plan.membership.create') }}" 
                                class="btn btn-secondary"
                                data-title="{{ __('Create Plan Membership') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create Plan Membership') }}
                                </a>
                            </div>
                        @endcan
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable">
                            <thead>
                                <tr>
                                    <th width="5%">{{ __('#') }}</th>
                                    <th>{{ __('Plan Name') }}</th>
                                    <th>{{ __('Price') }}</th>
                                    <th>{{ __('Discount (%)') }}</th>
                                    <th>{{ __('Price Discount') }}</th>
                                    <th>{{ __('Qty Duration') }}</th>
                                        @canany(['show-plan-membership', 'edit-plan-membership','delete-plan-membership'])
                                            <th>{{ __('Action') }}</th>
                                        @endcanany
                                </tr>
                            </thead>
                            <tbody>
                                @php $loopIndex = 1; @endphp
                                @foreach($results as $result)
                                    <tr>
                                        <td>{{ $loopIndex++ }}</td>
                                        <td>{{ $result->plan_name }}</td>
                                        <td>{{ subscriptionPaymentSettings()['CURRENCY_SYMBOL'] }} {{ $result->price }}</td>
                                        <td>{{ $result->percent_discount }} {{ __('%') }} </td>
                                        <td>{{ subscriptionPaymentSettings()['CURRENCY_SYMBOL'] }} {{ $result->price_discount }}</td>
                                        <td>{{ $result->qty }} {{ $result->duration }}</td>
                                        @canany(['show-plan-membership', 'edit-plan-membership','delete-plan-membership'])
                                            <td>
                                                <form action="{{ route('admin.plan.membership.destroy', $result->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')

                                                    @can('edit-plan-membership')
                                                            <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit Plan Membership ') }}" href="{{ route('admin.plan.membership.edit', $result->id) }}" data-title="{{ __('Edit Plan Membership') }}">
                                                            <i data-feather="edit"></i>
                                                        </a>
                                                    @endcan

                                                    @can('delete-plan-membership')
                                                        <a href="#"
                                                            class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                            data-dialog-title="Are you sure you want to delete this record?"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Delete Plan Membership') }}"
                                                            data-dialog-text="This record cannot be restored after delete. Do you want to confirm?">
                                                            <i data-feather="trash-2"></i>
                                                        </a>
                                                    @endcan

                                                    @can('show-plan-membership')
                                                        <a class="avtar avtar-xs btn-link-secondary text-info"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Detail Plan Membership') }}"
                                                            href="{{ route('admin.plan.membership.detail', $result->id) }}"
                                                            data-title="{{ __('Detail Plan Membership') }}">
                                                            <i data-feather="info"></i>
                                                        </a>
                                                    @endcan
                                                </form>
                                            </td>
                                        @endcanany
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection