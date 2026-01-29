@extends('layouts.app')

@section('page-title')
    {{ __('Membership Suspension') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Membership Suspension') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2 justify-content-end">
                        @can('create-suspension')
                            <div class="col-auto">
                                <a href="{{ route('membership-suspension.create') }}" 
                                class="btn btn-secondary"
                                data-title="{{ __('Create Membership Suspension') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create Suspension') }}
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
                                    <th>{{ __('Member') }}</th>
                                    <th>{{ __('Start Date') }}</th>
                                    <th>{{ __('End Date') }}</th>
                                    <th>{{ __('Status') }}</th>
                                        @canany(['edit-suspension', 'delete-suspension'])
                                            <th>{{ __('Action') }}</th>
                                        @endcanany
                                </tr>
                            </thead>
                            <tbody>
                                @php $loopIndex = 1; @endphp
                                @foreach ($membershipSuspensions as $suspension)
                                    <tr>
                                        <td>{{ $loopIndex++ }}</td>
                                        <td>{{ $suspension?->members?->first_name }} {{ $suspension?->members?->last_name }}</td>
                                        <td>{{ dateFormat($suspension->start_date) }}</td>
                                        <td>{{ dateFormat($suspension->end_date) }}</td>
                                        <td>
                                            @if ($suspension->status == 'Approved' || $suspension->status == 'Permanent')
                                                <span class="badge text-bg-success">{{ $suspension->status }}</span>
                                            @elseif($suspension->status == 'Pending')
                                                <span class="badge text-bg-warning">{{ $suspension->status }}</span>
                                            @else
                                                <span class="badge text-bg-danger">{{ $suspension->status }}</span>
                                            @endif
                                        </td>
                                        @canany(['edit-suspension', 'delete-suspension'])
                                            <td>
                                                <form action="{{ route('membership-suspension.destroy', $suspension->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')

                                                    @can('edit-suspension')
                                                         <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit Membership Suspension') }}" href="{{ route('membership-suspension.edit', $suspension->id) }}" data-title="{{ __('Edit Membership Suspension') }}">
                                                            <i data-feather="edit"></i>
                                                        </a>
                                                    @endcan

                                                    @can('delete-suspension')
                                                        <a href="#"
                                                            class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                            data-dialog-title="Are you sure you want to delete this record?"
                                                            data-dialog-text="This record cannot be restored after delete. Do you want to confirm?">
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
    </div>
@endsection
