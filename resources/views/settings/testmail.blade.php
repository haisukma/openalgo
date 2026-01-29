@extends('layouts.app')

@section('page-title')
{{ __('Send Test Email') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('setting.index') }}">{{ __('Settings') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Send Test Email') }}</li>
</ul>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <form action="{{ route('setting.smtp.testing') }}" method="POST">
                @csrf

                <div class="card-header d-flex justify-content-start align-items-center gap-2">
                    <a href="{{ route('setting.index') }}" class="btn btn-light">
                        {{ __('Back') }}
                    </a>
                    <button type="submit" class="btn btn-secondary">{{ __('Send Mail') }}</button>
                </div>

                <div class="card-body">
                    <div class="row">
                        <div class="form-group col-md-3">
                            <div class="col-md-12 mb-3">
                            <label for="email" class="form-label">Test Email</label>
                            <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" placeholder="Enter User Email" value="{{ old('email', Auth::user()->email) }}" autofocus>
                                @error('email')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
