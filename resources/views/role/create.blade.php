@extends('layouts.app')
@section('page-title')
{{ __('Create Role') }}
@endsection
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
<li class="breadcrumb-item"><a href="{{ route('role.index') }}">{{ __('Role') }}</a></li>
<li class="breadcrumb-item" aria-current="Create"> {{ __('Create') }}</li>
@endsection

@section('content')
<div class="row">
    <div class="col-sm-12">
        <div class="card">
            <form action="{{ route('role.store') }}" method="POST">
                @csrf
                
                <div class="card-header d-flex justify-content-start align-items-center gap-2">
                    <a href="{{ route('role.index') }}" class="btn btn-dark">
                        <i data-feather="chevrons-left"></i>
                        {{ __('Back') }}
                    </a>
                    <button type="submit" class="btn btn-secondary">
                        <i data-feather="plus-circle"></i>
                        {{ __('Create') }}
                    </button>
                </div>

                <div class="card-body">
                    <div class="mb-3">
                        <label for="title" class="form-label">{{ __('Role Title') }}</label>
                        <input type="text" name="title" id="title" class="form-control @error('title') is-invalid @enderror" placeholder="{{ __('Enter Role Title') }}" value="{{ old('title') }}">
                        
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
                                                    <input 
                                                        class="form-check-input" 
                                                        type="checkbox" 
                                                        name="user_permission[]" 
                                                        id="{{ $permission->module->id }}_permission{{ $permission->id }}" 
                                                        value="{{ $permission->id }}" 
                                                        {{ in_array($permission->id, old('user_permission', [])) ? 'checked' : '' }}>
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
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
