@extends('layouts.app')
@section('page-title')
{{ __('Edit Role') }}
@endsection
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
<li class="breadcrumb-item"><a href="{{ route('role.index') }}">{{ __('Role') }}</a></li>
<li class="breadcrumb-item" aria-current="Edit"> {{ __('Edit') }}</li>
@endsection

@section('content')
<div class="row">
    <div class="col-sm-12">
        <div class="card">
            <form action="{{ route('role.update', $role->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="card-header d-flex justify-content-start align-items-center gap-2">
                    <a href="{{ route('role.index') }}" class="btn btn-dark">
                        <i data-feather="chevrons-left"></i>
                        {{ __('Back') }}
                    </a>
                    <button type="submit" class="btn btn-secondary">
                        <i data-feather="edit"></i>
                        {{ __('Edit') }}
                    </button>
                </div>

                <div class="card-body">
                    <div class="mb-3">
                        <label for="title" class="form-label">{{ __('Role Title') }}</label>
                        <input type="text" name="title" id="title" class="form-control @error('title') is-invalid @enderror" placeholder="{{ __('Enter Role Title') }}" value="{{ old('title', $role->name) }}">
                        
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <div class="row">
                            <div class="col-12">
                                @php
                                    $groupedPermissions = $permissionList->groupBy('module.module_name');
                                @endphp

                                @foreach ($groupedPermissions as $moduleName => $permissions)
                                    <div class="mb-3">
                                        <h4 class="fw-bold text-primary mb-2">{{ $moduleName }}</h4>
                                        <div class="row mb-2">
                                            @foreach ($permissions as $permission)
                                                <div class="form-check form-check-inline col-md-3">
                                                    <input class="form-check-input @error('user_permission') is-invalid @enderror" type="checkbox" name="user_permission[]" id="{{ $permission->module->id }}_permission{{ $permission->id }}" value="{{ $permission->id }}" 
                                                        {{ in_array($permission->id, old('user_permission', $assignPermission)) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="{{ $permission->module->id }}_permission{{ $permission->id }}">
                                                        {{ $permission->permission }}
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                        <hr>
                                    </div>
                                @endforeach
                            </div>

                            @error('user_permission')
                                <div class="invalid-feedback d-block">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
