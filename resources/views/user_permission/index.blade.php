@extends('layouts.app')
@section('page-title')
    {{ __('List Permission') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('List Permission') }}</li>
@endsection
@push('script-page')
@endpush
@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2 justify-content-end">
                        @can('create-permission')
                            <div class="col-auto">
                                <a href="{{ route('permission.create') }}" class="btn btn-secondary" data-size="md" data-title="{{ __('Create New Permission') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> 
                                    {{ __('Create Permission') }}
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
                                    <th>{{ __('Permission') }}</th>
                                    <th>{{ __('Directive Can') }}</th>
                                    @if(auth()->user()->hasRole('root'))
                                        <th>{{ __('Roles') }}</th>
                                    @endif
                                    <th>{{ __('Module Name') }}</th>
                                    @canany(['edit-permission', 'delete-permission'])
                                        <th class="text-right">{{ __('Action') }}</th>
                                    @endcanany 
                                </tr>
                            </thead>
                            <tbody>
                                @php $loopIndex = 1; @endphp
                                @foreach ($permissionData as $data)
                                    <tr>
                                        <td>{{ $loopIndex++ }}</td>
                                        <td>{{ $data->permission }} </td>
                                        <td>{{ $data->name }} </td>
                                        @if(auth()->user()->hasRole('root'))
                                            <td>{{ RoleName($data->id) }} </td>
                                        @endif
                                        <td>{{ $data->module?->module_name }} </td>
                                        @canany(['edit-permission', 'delete-permission'])
                                            <td>
                                                <form action="{{ route('permission.destroy', $data->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')

                                                    @can('delete-permission')
                                                        <a href="#" class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                            data-dialog-title="Are you sure you want to delete this record?"
                                                            data-dialog-text="This record cannot be restored after delete. Do you want to confirm?"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Detete Permanently to Permission') }}">
                                                            <i data-feather="trash-2"></i>
                                                        </a>
                                                    @endcan

                                                    @can('edit-permission')                                                    
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit Permission') }}" href="{{ route('permission.edit', $data->id) }}" data-title="{{ __('Edit Permission') }}">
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
