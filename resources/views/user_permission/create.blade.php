@extends('layouts.app')

@section('page-title')
{{ __('Create Permission') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('permission.index') }}">{{ __('Permission') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Create Permission') }}</li>
</ul>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <form action="{{ url('permission') }}" method="POST">
                @csrf

                <div class="card-header d-flex justify-content-start align-items-center gap-2">
                    <a href="{{ route('permission.index') }}" class="btn btn-dark">
                        <i data-feather="chevrons-left"></i>
                        {{ __('Back') }}
                    </a>
                    <button type="submit" class="btn btn-secondary">
                        <i data-feather="plus-circle"></i>
                        {{ __('Create') }}
                    </button>
                </div>

                <div class="card-body">
                    <div class="row">

                        <div class="form-group col-md-4">
                            <label for="title" class="form-label">{{ __('Permission Title') }}</label>
                            <input type="text" name="title" id="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title') }}" placeholder="{{ __('Permission Title') }}" autofocus>

                            @error('title')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="module_id" class="form-label">{{ __('Module Name') }}</label>
                            <select name="module_id" id="module_id" class="basic-select form-control @error('module_id') is-invalid @enderror">
                                @foreach($modules as $id => $name)
                                <option value="{{ $id }}" {{ old('module_id') == $id ? 'selected' : '' }}>{{ $name }}</option>
                                @endforeach
                            </select>
                            @error('module_id')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="user_roles" class="form-label">{{ __('User Roles') }}</label>
                            <select name="user_roles[]" id="user_roles" class="form-control hidesearch @error('user_roles') is-invalid @enderror" multiple data-placeholder="Select User Roles">
                                @foreach($userRoles as $key => $role)
                                <option value="{{ $key }}" @if(collect(old('user_roles'))->contains($key)) selected @endif>
                                    {{ ucwords($role) }}
                                </option>
                                @endforeach
                            </select>

                            @error('user_roles')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        @if(auth()->user()->hasRole('root'))
                            <div class="form-group col-md-12">
                                <label for="is_only_root" class="form-label">{{ __('Is Only Root Permission?') }}</label>
                                <div class="form-check form-switch">
                                    <input type="checkbox" name="is_only_root" value="1" class="form-check-input" role="switch" {{ old('is_only_root') ? 'checked' : '' }}>
                                </div>

                                @error('is_only_root')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
