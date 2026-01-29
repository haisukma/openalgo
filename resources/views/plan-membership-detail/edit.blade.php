@extends('layouts.app')

@section('page-title')
    {{ __('Edit Features Detail') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb">
        <li class="breadcrumb-item">
            <a href="{{ route('admin.feature.detail.index') }}">{{ __('Features Detail') }}</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">
            {{ __('Edit Features Detail') }}
        </li>
    </ul>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <form action="{{ route('admin.feature.detail.update', $id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="card-header d-flex justify-content-start align-items-center gap-2">
                    <a href="{{ route('admin.feature.detail.index') }}" class="btn btn-dark">
                        <i data-feather="chevrons-left"></i>
                        {{ __('Back') }}
                    </a>
                    <button type="submit" class="btn btn-secondary">
                        <i data-feather="edit"></i>
                        {{ __('Edit') }}
                    </button>
                </div>

                <div class="card-body">
                    <div class="row">
                        <div class="form-group col-md-4">
                            <label for="feature_name" class="form-label">{{ __('Feature Name') }}</label>
                            <input type="text" name="feature_name" id="feature_name" class="form-control @error('feature_name') is-invalid @enderror" value="{{ old('feature_name', $result->permission ?? '') }}" placeholder="{{ __('Feature Name') }}" autocomplete="off" autofocus>
                            
                            @error('feature_name')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="category_feature" class="form-label">{{ __('Category Feature') }}</label>
                            <select name="category_feature" id="category_feature" class="basic-select form-control @error('category_feature') is-invalid @enderror">
                                @foreach($modules as $modules_id => $name)
                                    <option value="{{ $modules_id }}" {{ old('category_feature', $result->module_id ?? '') == $modules_id ? 'selected' : '' }}>
                                        {{ $name }}
                                    </option>
                                @endforeach
                            </select>

                            @error('category_feature')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="user_roles" class="form-label">{{ __('Access Feature') }}</label>
                            <select name="user_roles[]" id="user_roles" class="form-control hidesearch @error('user_roles') is-invalid @enderror" multiple>
                                @foreach($userRoles as $key => $role)
                                    <option value="{{ $key }}" 
                                        @if(collect(old('user_roles', $assignRoles))->contains($key)) selected @endif>
                                        {{ ucwords($role) }}
                                    </option>
                                @endforeach
                            </select>

                            @error('user_roles')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-12">
                            <label for="is_active_feature" class="form-label">{{ __('Is Active Feature?') }}</label>
                            <div class="form-check form-switch">
                                <input type="checkbox" name="is_active_feature" class="form-check-input" role="switch" {{ old('is_active_feature', $result->is_active_feature) ? 'checked' : '' }}>
                            </div>
                        </div>

                        @if($result->features)
                            <div class="form-group col-md-12">
                                <label for="is_active" class="form-label">{{ __('Show This Feature on the Landing Page?') }}</label>
                                <div class="form-check form-switch">
                                    <input type="checkbox" name="is_active" class="form-check-input" role="switch" {{ old('is_active', $result->features->is_active) ? 'checked' : '' }}>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection