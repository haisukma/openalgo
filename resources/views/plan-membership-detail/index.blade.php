@extends('layouts.app')
@section('page-title')
    {{ __('List Features Detail') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('List Features Detail') }}</li>
@endsection
@push('script-page')
@endpush
@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2 d-flex justify-content-end">
                        @can('create-features-detail')
                            <div class="col-auto">
                                <a href="{{ route('admin.feature.detail.create') }}" class="btn btn-secondary" data-size="md" data-title="{{ __('Create Features Detail') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create Features Detail') }}</a>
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
                                    <th>{{ __('Features Detail') }}</th>
                                    <th>{{ __('Directive Can') }}</th>
                                    <th>{{ __('Features Name') }}</th>
                                    <th>{{ __('Active Feature') }}</th>
                                    <th>{{ __('Show Feature') }}</th>
                                    <th>{{ __('Access Feature') }}</th>
                                    @canany(['edit-features-detail', 'delete-features-detail'])
                                        <th class="text-right">{{ __('Action') }}</th>
                                    @endcanany 
                                </tr>
                            </thead>
                            <tbody>
                                @php $loopIndex = 1; @endphp
                                @foreach ($results as $data)
                                    <tr>
                                        <td>{{ $loopIndex++ }}</td>
                                        <td>{{ $data->permission }} </td>
                                        <td>{{ $data->name }} </td>
                                        <td>{{ $data->module?->module_name }} </td>
                                        <td>{{ $data->is_active_feature ? 'Yes' : 'No' }} </td>
                                        <td>{{ $data->features?->is_active ? 'Show' : 'Hide' }} </td>
                                        <td>{{ ucwords(RoleName($data->id)) ?? '' }} </td>
                                        @canany(['edit-features-detail', 'delete-features-detail'])
                                            <td>
                                                <form action="{{ route('admin.feature.detail.destroy', $data->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')

                                                    @can('delete-features-detail')
                                                        <a href="#" class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                            data-dialog-title="Are you sure you want to delete this record?"
                                                            data-dialog-text="This record cannot be restored after delete. Do you want to confirm?"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Detete Permanently to Permission') }}">
                                                            <i data-feather="trash-2"></i>
                                                        </a>
                                                    @endcan

                                                    @can('edit-features-detail')                                                    
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit Features Detail') }}" href="{{ route('admin.feature.detail.edit', $data->id) }}" data-title="{{ __('Edit Features Detail') }}">
                                                            <i data-feather="edit"></i>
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
