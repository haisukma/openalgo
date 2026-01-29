@extends('layouts.app')

@section('page-title')
{{ __('Edit Account Member') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('member.admin.index') }}">{{ __('Member Account List') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Edit Account Member') }}</li>
</ul>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <form action="{{ route('member.admin.update', $id) }}" method="POST" enctype="multipart/form-data">
                @method('PUT')
                @csrf

                <div class="card-header d-flex justify-content-start align-items-center gap-2">
                    <a href="{{ route('member.admin.index') }}" class="btn btn-dark">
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
                            <label for="member_name" class="form-label">Username</label>
                            <input type="text" name="member_name" id="member_name" class="form-control @error('member_name') is-invalid @enderror" value="{{ old('member_name', $record->name ?? '') }}" placeholder="Enter Username" autocomplete="off" autofocus>
                                @error('member_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="member_email" class="form-label">Email</label>
                            <input type="text" name="member_email" id="member_email" class="form-control @error('member_email') is-invalid @enderror" value="{{ old('member_email', $record->email ?? '') }}" placeholder="Enter email"  autocomplete="off">
                                @error('member_email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="member_password" class="form-label">Password</label>
                            <input type="password" name="member_password" id="member_password" class="form-control @error('member_password') is-invalid @enderror" placeholder="Enter password" autocomplete="new-password">
                                @error('member_password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="phone_number" class="form-label">Phone Number</label>
                            <input type="text" name="phone_number" id="phone_number" class="form-control @error('phone_number') is-invalid @enderror" value="{{ old('phone_number', $record->phone_number ?? '') }}"  placeholder="Enter phone number" autocomplete="off">
                                @error('phone_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="profile" class="form-label">Profile</label>
                            <input type="file" name="profile" id="profile" class="form-control @error('profile') is-invalid @enderror">
                                @error('profile')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                @if (!empty($record->profile))
                                <small class="form-text text-muted">
                                    <a href="{{ asset('storage/'.$record->profile) }}" target="_blank">{{ __('View Current Image') }}</a>
                                </small>
                                @endif
                        </div>

                        <div class="col-md-6 form-group">
                            <label for="section_enabled" class="form-label">{{ __('Email Verified') }}</label>
                            <div class="form-check form-switch">
                                <input type="checkbox" name="email_verified_at" value="active" class="form-check-input" role="switch" {{ old('email_verified_at', $record->email_verified_at) ? 'checked' : '' }}>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection