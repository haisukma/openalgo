@extends('layouts.app')

@section('page-title')
    {{ __('List Modules And Features') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('List Modules And Features') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2 justify-content-end">
                        @can('create-module')
                            <div class="col-auto">
                                <a href="{{ route('module.create') }}" 
                                class="btn btn-secondary"
                                data-title="{{ __('Create Module') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create Module Features') }}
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
                                    <th width="25%">{{ __('Module Features Name') }}</th>
                                    <th width="25%">{{ __('Module Features Status') }}</th>
                                    <th width="25%">{{ __('Is a Feature?') }}</th>
                                    @if(auth()->user()->hasRole('root'))
                                        <th width="15%">{{ __('Only Root Access?') }}</th>
                                    @endif
                                    @canany(['edit-module', 'delete-module'])
                                        <th width="15%">{{ __('Action') }}</th>
                                    @endcanany
                                </tr>
                            </thead>
                            <tbody>
                                @php $loopIndex = 1; @endphp
                                @foreach ($results as $result)
                                    <tr>
                                        <td>{{ $loopIndex++ }}</td>
                                        <td>{{ $result->module_name }}</td>
                                        <td>{{ $result->is_active ? 'Active' : 'Inactive' }}</td>
                                        <td>{{ $result->is_featured ? 'Yes' : 'No' }}</td>
                                        @if(auth()->user()->hasRole('root'))
                                            <td>{{ $result->is_only_root ? 'Yes' : 'No' }}</td>
                                        @endif
                                        @canany(['edit-module', 'delete-module'])
                                            <td>
                                                <form action="{{ route('module.destroy', $result->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')

                                                    @can('edit-module')
                                                         <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit Module') }}" href="{{ route('module.edit', $result->id) }}" data-title="{{ __('Edit Module') }}">
                                                            <i data-feather="edit"></i>
                                                        </a>
                                                    @endcan

                                                    @can('delete-module')
                                                        <a href="#" class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                            data-dialog-title="Are you sure you want to delete this record?"
                                                            data-dialog-text="This record cannot be restored after delete. Do you want to confirm?"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Detete Permanently to Module') }}">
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