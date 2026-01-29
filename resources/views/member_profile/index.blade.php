@extends('layouts.app')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/litepicker.css') }}">
<link rel="stylesheet" href="{{ asset('css/custom-litepicker.css') }}">
@endsection

@section('page-title')
{{ __('Member Profile') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Member Profile') }}</li>
</ul>
@endsection

@section('content')
<div class="row">
    <form action="{{ route('member.profile.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <button type="submit" class="btn btn-secondary">{{ __('Submit') }}</button>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="form-group col-md-4">
                            <label for="first_name" class="form-label">{{ __('First Name') }}</label>
                            <input type="text" name="first_name" class="form-control @error('first_name') is-invalid @enderror" value="{{ old('first_name', $member->first_name ?? '') }}" placeholder="{{ __('Enter first name') }}" autocomplete="off" autofocus>
                            @error('first_name') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="last_name" class="form-label">{{ __('Last Name') }}</label>
                            <input type="text" name="last_name" class="form-control @error('last_name') is-invalid @enderror" value="{{ old('last_name', $member->last_name ?? '') }}" placeholder="{{ __('Enter last name') }}" autocomplete="off">
                            @error('last_name') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="dob" class="form-label">{{ __('Date of Birth') }}</label>
                            <input type="text" name="dob" class="form-control @error('dob') is-invalid @enderror" value="{{ old('dob', $member->dob ?? '') }}" id="dob" autocomplete="off" readonly placeholder="Select date of birth">
                            @error('dob') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="gender" class="form-label">{{ __('Gender') }}</label>
                            <select name="gender" class="basic-select form-control @error('gender') is-invalid @enderror">
                                <option value="">{{ __('Select Gender') }}</option>
                                <option value="Male" {{ old('gender', $member->gender ?? '') == 'Male' ? 'selected' : '' }}>Male</option>
                                <option value="Female" {{ old('gender', $member->gender ?? '') == 'Female' ? 'selected' : '' }}>Female</option>
                            </select>
                        </div>
                            @error('gender') <span class="invalid-feedback">{{ $message }}</span> @enderror

                        <div class="form-group col-md-4">
                            <label for="address" class="form-label">Address</label>
                            <textarea name="address" class="form-control @error('address') is-invalid @enderror" placeholder="Enter address" rows="3">{{ old('address', $member->address ?? '') }}</textarea>
                            @error('address')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group col-md-4">
                            <label for="emergency_contact_information" class="form-label">{{ __('Emergency Contact Information') }}</label>
                            <textarea name="emergency_contact_information" rows="3" class="form-control @error('emergency_contact_information') is-invalid @enderror" placeholder="{{ __('Enter emergency contact information') }}">{{ old('emergency_contact_information', $member->emergency_contact_information ?? '') }}</textarea>
                            @error('emergency_contact_information') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>

                        <div class="form-group col-md-12">
                            <label for="notes" class="form-label">{{ __('Notes') }}</label>
                            <textarea name="notes" rows="5" class="form-control @error('notes') is-invalid @enderror" placeholder="{{ __('Enter note') }}">{{ old('notes', $member->notes ?? '') }}</textarea>
                            @error('notes') <span class="invalid-feedback">{{ $message }}</span> @enderror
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
@endsection