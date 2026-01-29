@extends('layouts.app')
@section('page-title')
    {{ __('Role List') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('Role') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2 justify-content-end">
                        @can('create-role')
                            <div class="col-auto">
                                <a href="{{ route('role.create') }}" class="btn btn-secondary">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create Role') }}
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
                                    <th>{{ __('Role') }}</th>
                                    <th>{{ __('Assigned Users') }}</th>
                                    <th>{{ __('Assigned Permissions') }}</th>
                                    @canany(['edit-role', 'delete-role'])
                                        <th class="text-right">{{ __('Action') }}</th>
                                    @endcanany
                                </tr>
                            </thead>
                            <tbody>
                                @php $loopIndex = 1; @endphp
                                @foreach ($roleData as $role)
                                    <tr>
                                        <td>{{ $loopIndex++ }}</td>
                                        <td>{{ ucwords($role->name) }} </td>
                                        <td>{{ $role->users_count ?? 0 }} {{ __('Users') }}</td>
                                        <td>{{ $role->permissions()->count() ?? 0 }} {{ __('Permissions') }}</td>
                                        @canany(['edit-role', 'delete-role'])
                                            <td>
                                                <div class="cart-action">
                                                    <form action="{{ route('role.destroy', $role->id) }}" method="POST" style="display:inline;">
                                                        @csrf
                                                        @method('DELETE')

                                                        @can('edit-role')
                                                            <a  class="avtar avtar-xs btn-link-secondary text-secondary"
                                                                data-bs-toggle="tooltip" 
                                                                title="{{ __('Edit') }}"
                                                                href="{{ route('role.edit', $role->id) }}">
                                                                <i data-feather="edit"></i>
                                                            </a>
                                                        @endcan

                                                        @can('delete-role')
                                                            <a href="#" class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" data-dialog-title="Are you sure you want to delete this record?" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Delete Role') }}" data-dialog-text="This record cannot be restored after delete. Do you want to confirm?">
                                                                <i data-feather="trash-2"></i>
                                                            </a>
                                                        @endcan
                                                    </form>
                                                </div>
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
