@extends('layouts.app')

@section('page-title')
{{ __('Create User') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('users.index') }}">{{ __('List User') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Create User') }}</li>
</ul>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <form action="{{ route('users.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="card-header d-flex justify-content-start align-items-center gap-2">
                    <a href="{{ route('users.index') }}" class="btn btn-dark">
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
                            <label for="name" class="form-label">{{ __('Username') }}</label>
                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" placeholder="{{ __('Enter Name') }}" value="{{ old('name') }}" autocomplete="off" autofocus>

                            @error('name')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="email" class="form-label">{{ __('Email') }}</label>
                            <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" placeholder="{{ __('Enter email') }}" value="{{ old('email') }}" autocomplete="off">

                            @error('email')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="password" class="form-label">{{ __('Password') }}</label>
                            <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" placeholder="{{ __('Enter password') }}" minlength="6" autocomplete="off">

                            @error('password')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="role" class="form-label">{{ __('Assign Role') }}</label>
                            <select name="role" id="role" class="form-control hidesearch">
                                @foreach($userRoles as $id => $role)
                                    <option value="{{ $id }}" {{ old('role') == $id ? 'selected' : '' }}>
                                        {{ $role }}
                                    </option>
                                @endforeach
                            </select>

                            @error('role')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="phone_number" class="form-label">{{ __('Phone Number') }}</label>
                            <input type="text" name="phone_number" id="phone_number" class="form-control @error('phone_number') is-invalid @enderror" placeholder="{{ __('Enter phone number') }}" value="{{ old('phone_number') }}">

                            @error('phone_number')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="profile" class="form-label">{{ __('Profile') }}</label>
                            <input type="file" name="profile" id="profile" class="form-control @error('profile') is-invalid @enderror">

                            @error('profile')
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
