@extends('layouts.app')

@section('page-title')
{{ __('Feature') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb mb-0">
    <li class="breadcrumb-item">
        <a href="{{ route('dashboard') }}">
            {{ __('Dashboard') }}
        </a>
    </li>
    <li class="breadcrumb-item active">
        <a href="#">{{ __('Feature') }}</a>
    </li>
</ul>
@endsection

@section('content')
<div class="row">
    <div class="col-sm-12">
        <div class="card table-card">
            <div class="card-header">
                <div class="row align-items-center g-2">
                    <div class="col">
                        <h5>
                            {{ __('List Feature') }}
                        </h5>
                    </div>
                    @can('create membership plan')
                    <div class="col-auto">
                        <a href="{{ route('admin.feature.create') }}" class="btn btn-secondary" data-title="{{ __('Create Feature') }} ">
                            <i class="ti ti-circle-plus align-text-bottom"></i>
                            {{ __('Create Feature') }}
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
                                <th>{{ __('Feature Name') }}</th>
                                <th>{{ __('Feature Slug') }}</th>
                                @canany(['create membership plan', 'show membership plan','edit membership plan','delete membership plan'])
                                <th>{{ __('Action') }}</th>
                                @endcanany
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($results as $result)
                            <tr>
                                <td>{{ $result->feature_name }}</td>
                                <td>{{ $result->feature_slug }}</td>
                                @canany(['create membership plan', 'show membership plan','edit membership plan','delete membership plan'])
                                    <td>
                                        <form action="{{ route('admin.feature.destroy', $result->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')

                                            @can('edit membership plan')
                                                <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit Feature') }}" href="{{ route('admin.feature.edit', $result->id) }}" data-title="{{ __('Edit Feature') }}">
                                                    <i data-feather="edit"></i>
                                                </a>
                                            @endcan

                                            @can('delete membership plan')
                                                <a href="#" class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" data-dialog-title="Are you sure you want to delete this record?" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Delete Feature') }}" data-dialog-text="This record cannot be restored after delete. Do you want to confirm?">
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
