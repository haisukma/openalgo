@extends('layouts.app')

@section('page-title')
{{ __('Create Feature') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('admin.feature.index') }}">{{ __('List Feature') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Edit Feature') }}</li>
</ul>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <form action="{{ route('admin.feature.update', $result->id) }}" method="POST">
                @method('PUT')
                @csrf

                <div class="card-header d-flex justify-content-start align-items-center gap-2">
                    <a href="{{ route('admin.feature.index') }}" class="btn btn-light">
                        {{ __('Back') }}
                    </a>
                    <button type="submit" class="btn btn-secondary">{{ __('Edit') }}</button>
                </div>

                <div class="card-body">
                    <div class="row">
                        <div class="form-group col-md-3">
                            <label for="feature_name" class="form-label">Feature Name</label>
                            <input type="text" name="feature_name" id="feature_name" class="form-control @error('feature_name') is-invalid @enderror" value="{{ old('feature_name', $result->feature_name) }}" autocomplete="off" autofocus>
                            
                            @error('feature_name')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection