@extends('layouts.app')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/litepicker.css') }}">
<link rel="stylesheet" href="{{ asset('css/custom-litepicker.css') }}">
@endsection

@section('page-title')
{{ __('Create Account Member') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('member.admin.index') }}">{{ __('Member Account List') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Create Account Member') }}</li>
</ul>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <form action="{{ route('member.admin.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="card-header d-flex justify-content-start align-items-center gap-2">
                    <a href="{{ route('member.admin.index') }}" class="btn btn-dark">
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
                            <label for="member_name" class="form-label">Username</label>
                            <input type="text" name="member_name" id="member_name" class="form-control @error('member_name') is-invalid @enderror" value="{{ old('member_name') }}" placeholder="Enter Username" autocomplete="off" autofocus>
                            @error('member_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="member_email" class="form-label">Email</label>
                            <input type="text" name="member_email" id="member_email" class="form-control @error('member_email') is-invalid @enderror" placeholder="Enter email" value="{{ old('member_email') }}" autocomplete="off">
                            @error('member_email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="member_password" class="form-label">Password</label>
                            <input type="password" name="member_password" id="member_password" class="form-control @error('member_password') is-invalid @enderror" value="{{ old('member_password') }}" placeholder="Enter password" autocomplete="new-password">
                            @error('member_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="phone_number" class="form-label">Phone Number</label>
                            <input type="text" name="phone_number" id="phone_number" class="form-control @error('phone_number') is-invalid @enderror" value="{{ old('phone_number') }}" placeholder="Enter phone number" autocomplete="off">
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
                        </div>

                        <div class="col-md-6 form-group">
                            <label for="section_enabled" class="form-label">{{ __('Email Verified') }}</label>
                            <div class="form-check form-switch">
                                <input type="checkbox" name="email_verified_at" value="active" class="form-check-input" role="switch">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item">{{ __('Data Profile Member') }}</li>
                    </ul>
                        <div class="row">
                            <div class="form-group col-md-4">
                                <label for="first_name" class="form-label">First Name</label>
                                <input type="text" name="first_name" id="first_name" class="form-control @error('first_name') is-invalid @enderror" placeholder="Enter first name" value="{{ old('first_name') }}" autocomplete="off">
                                @error('first_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group col-md-4">
                                <label for="last_name" class="form-label">Last Name</label>
                                <input type="text" name="last_name" id="last_name" class="form-control @error('last_name') is-invalid @enderror" placeholder="Enter last name" value="{{ old('last_name') }}" autocomplete="off">
                                @error('last_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group col-md-4">
                                <label for="gender" class="form-label">Gender</label>
                                <select name="gender" id="gender" class="form-control hidesearch basic-select @error('gender') is-invalid @enderror">
                                    <option value="">Select gender</option>
                                    <option value="Male" {{ old('gender') == 'Male' ? 'selected' : '' }}>Male</option>
                                    <option value="Female" {{ old('gender') == 'Female' ? 'selected' : '' }}>Female</option>
                                </select>

                                @error('gender')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="form-group col-md-4">
                                <label for="dob" class="form-label">Date of Birth</label>
                                <input type="text" name="dob" id="dob" class="form-control @error('dob') is-invalid @enderror" value="{{ old('dob') }}" readonly placeholder="Select date of birth" autocomplete="off">
                                @error('dob')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group col-md-4">
                                <label for="address" class="form-label">Address</label>
                                <textarea name="address" id="address" class="form-control @error('address') is-invalid @enderror" placeholder="Enter address" rows="3">{{ old('address') }}</textarea>
                                @error('address')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group col-md-4">
                                <label for="emergency_contact_information" class="form-label">Emergency Contact Information</label>
                                <textarea name="emergency_contact_information" id="emergency_contact_information" class="form-control @error('emergency_contact_information') is-invalid @enderror" placeholder="Enter emergency contact information" rows="3">{{ old('emergency_contact_information') }}</textarea>
                                @error('emergency_contact_information')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group col-md-12">
                                <label for="notes" class="form-label">Notes</label>
                                <textarea name="notes" id="notes" class="form-control @error('notes') is-invalid @enderror" placeholder="Enter note" rows="5">{{ old('notes') }}</textarea>
                                @error('notes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
            </form>
        </div>
    </div>
</div>
@endsection
@section('scripts')
<script src="{{ asset('js/litepicker.js') }}"></script>
<script>
document.addEventListener("DOMContentLoaded", () => {
  const config = {
    singleMode: true,
    format: 'YYYY-MM-DD',
    dropdowns: {
      months: true,
      years: true,
      colorYears: true,
      minYear: 1900,
      maxYear: new Date().getFullYear() + 5
    }
  };

  ['dob'].forEach(id => {
    const el = document.getElementById(id);
    if (el) new Litepicker({ element: el, ...config });
  });
});
</script>