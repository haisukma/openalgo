@extends('layouts.app')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/litepicker.css') }}">
<link rel="stylesheet" href="{{ asset('css/custom-litepicker.css') }}">
@endsection

@section('page-title')
{{ __('Profile Member') }}
@endsection


@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('member.admin.index') }}">{{ __('Account Member') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Profile Member') }}</li>
</ul>
@endsection

@section('content')
<div class="row">
    <form action="{{ route('member.admin.profile.update', $record->user_id) }}" method="POST" enctype="multipart/form-data">
        @method('PUT')
        @csrf

        <div class="col-md-12">
            <div class="card">
            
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
                            <label for="first_name" class="form-label">First Name</label>
                            <input type="text" name="first_name" id="first_name" class="form-control @error('first_name') is-invalid @enderror" placeholder="Enter first name" value="{{ old('first_name', $record->memberProfile->first_name ?? '') }}" autocomplete="off" autofocus>
                            @error('first_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="last_name" class="form-label">Last Name</label>
                            <input type="text" name="last_name" id="last_name" class="form-control @error('last_name') is-invalid @enderror" placeholder="Enter last name" value="{{ old('last_name', $record->memberProfile->last_name ?? '') }}" autocomplete="off">
                            @error('last_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="gender" class="form-label">Gender</label>
                            <select name="gender" id="gender" class="form-control hidesearch basic-select @error('gender') is-invalid @enderror">
                                <option value="">Select gender</option>
                                <option value="Male" {{ old('gender', $record->memberProfile->gender ?? '') == 'Male' ? 'selected' : '' }}>Male</option>
                                <option value="Female" {{ old('gender', $record->memberProfile->gender ?? '') == 'Female' ? 'selected' : '' }}>Female</option>
                            </select>

                            @error('gender')
                            <small class="text-danger d-block mt-1">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="dob" class="form-label">Date of Birth</label>
                            <input type="text" name="dob" id="dob" class="form-control @error('dob') is-invalid @enderror" value="{{ old('dob', $record->memberProfile->dob ?? '') }}" readonly placeholder="Select date of birth" autocomplete="off">
                            @error('dob')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="address" class="form-label">Address</label>
                            <textarea name="address" id="address" class="form-control @error('address') is-invalid @enderror" placeholder="Enter address" rows="3">{{ old('address', $record->memberProfile->address ?? '') }}</textarea>
                            @error('address')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="emergency_contact_information" class="form-label">Emergency Contact Information</label>
                            <textarea name="emergency_contact_information" id="emergency_contact_information" class="form-control @error('emergency_contact_information') is-invalid @enderror" placeholder="Enter emergency contact information" rows="3">{{ old('emergency_contact_information', $record->memberProfile->emergency_contact_information ?? '') }}</textarea>
                            @error('emergency_contact_information')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group col-md-12">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea name="notes" id="notes" class="form-control @error('notes') is-invalid @enderror" placeholder="Enter note" rows="5">{{ old('notes', $record->memberProfile->notes ?? '') }}</textarea>
                            @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
@section('scripts')
<script src="{{ asset('js/litepicker.js') }}"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
  new Litepicker({
    element: document.getElementById('dob'),
    singleMode: true,
    format: 'YYYY-MM-DD',
    dropdowns: {
      months: true,
      years: true,
      colorYears: true,
      minYear: 1900,
      maxYear: new Date().getFullYear() + 5
    }
  });
});
</script>
@endsection