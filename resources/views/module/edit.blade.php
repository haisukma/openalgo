@extends('layouts.app')

@section('page-title')
{{ __('Edit Module And Features') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('module.index') }}">{{ __('List Modules And Features') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Edit Module And Features') }}</li>
</ul>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <form action="{{ route('module.update', $result->id) }}" method="POST">
                @method('PUT')
                @csrf

                <div class="card-header d-flex justify-content-start align-items-center gap-2">
                    <a href="{{ route('module.index') }}" class="btn btn-dark">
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
                        <div class="form-group col-md-6">
                            <label for="module_name" class="form-label">{{ __('Module And Features Name') }}</label>
                            <input type="text" name="module_name" id="module_name" class="form-control @error('module_name') is-invalid @enderror" value="{{ old('module_name', $result->module_name) }}" placeholder="Enter Module Name" autocomplete="off" autofocus>
                            @error('module_name')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-3">
                            <label for="is_active" class="form-label">{{ __('Status Module') }}</label>
                            <select name="is_active" id="is_active" class="form-control basic-select @error('is_active') is-invalid @enderror">
                                <option value="" disabled {{ old('is_active', $result->is_active) == '' ? 'selected' : '' }}>Select Status</option>
                                <option value="1" {{ old('is_active', $result->is_active) == '1' ? 'selected' : '' }}>Active</option>
                                <option value="0" {{ old('is_active', $result->is_active) == '0' ? 'selected' : '' }}>Inactive</option>
                            </select>
                            @error('is_active')
                            <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-12">
                            <label for="is_feature" class="form-label">{{ __('What is a Feature Module?') }}</label>
                            <div class="form-check form-switch">
                                <input type="checkbox" name="is_feature" value="active" class="form-check-input" role="switch" {{ old('is_feature', $result->is_featured) ? 'checked' : '' }}>
                            </div>
                        </div>

                        @if(auth()->user()->hasRole('root'))
                            <div class="form-group col-md-12">
                                <label for="is_only_root" class="form-label">{{ __('Is Only Root Module?') }}</label>
                                <div class="form-check form-switch">
                                    <input type="checkbox" name="is_only_root" value="1" class="form-check-input" role="switch" {{ old('is_only_root', $result->is_only_root) ? 'checked' : '' }}>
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