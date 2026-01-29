@extends('layouts.app')

@section('styles')

@endsection

@section('page-title')
{{ __('Setting Footer') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Setting Footer') }}</li>
</ul>
@endsection

@section('content')
<div class="row">
    <div class="card">
        <form action="{{ route('settings.footer.store') }}" method="POST">
            @csrf

            <div class="card-header d-flex justify-content-start align-items-center gap-2">
                <button type="submit" class="btn btn-secondary">
                    <i class="ti ti-check"></i>
                    {{ __('Submit') }}
                </button>
            </div>

            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">{{ __('Footer Description') }}</label>
                            <textarea name="footer_description" rows="3" class="form-control @error('footer_description') is-invalid @enderror" placeholder="Enter footer description..." autocomplete="off" autofocus>{{ old('footer_description', settings()['footer_description'] ?? '') }}</textarea>

                            @error('footer_description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('App Store Link') }}</label>
                            <input type="text" name="footer_appstore_link" class="form-control @error('footer_appstore_link') is-invalid @enderror" value="{{ old('footer_appstore_link', settings()['footer_appstore_link'] ?? '') }}" placeholder="Enter app store link https://" autocomplete="off">

                            @error('footer_appstore_link')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('Play Store Link') }}</label>
                            <input type="text" name="footer_playstore_link" class="form-control @error('footer_playstore_link') is-invalid @enderror" value="{{ old('footer_playstore_link', settings()['footer_playstore_link'] ?? '') }}" placeholder="Enter play store link https://" autocomplete="off">

                            @error('footer_playstore_link')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('Address') }}</label>
                            <textarea name="footer_address" rows="3" class="form-control @error('footer_address') is-invalid @enderror" placeholder="Enter address...">{{ old('footer_address', settings()['footer_address'] ?? '') }}</textarea>

                            @error('footer_address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                    </div>

                    <div class="col-md-6">           
                        <div class="mb-3">
                            <label class="form-label">{{ __('Contact Email') }}</label>
                            <input type="email" name="footer_email" class="form-control @error('footer_email') is-invalid @enderror" value="{{ old('footer_email', settings()['footer_email'] ?? '') }}" placeholder="Enter contact email..." autocomplete="off">

                            @error('footer_email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('Phone Number 1') }}</label>
                            <input type="text" name="footer_phone_1" class="form-control @error('footer_phone_1') is-invalid @enderror" value="{{ old('footer_phone_1', settings()['footer_phone_1'] ?? '') }}" placeholder="Enter phone number..." autocomplete="off">

                            @error('footer_phone_1')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">{{ __('Phone Number 2') }}</label>
                            <input type="text" name="footer_phone_2" class="form-control @error('footer_phone_2') is-invalid @enderror" value="{{ old('footer_phone_2', settings()['footer_phone_2'] ?? '') }}" placeholder="Enter phone number..." autocomplete="off">

                            @error('footer_phone_2')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">{{ __('Facebook URL') }}</label>
                            <input type="text" name="footer_facebook" class="form-control @error('footer_facebook') is-invalid @enderror" value="{{ old('footer_facebook', settings()['footer_facebook'] ?? '') }}" placeholder="https://facebook.com/yourpage" autocomplete="off">
                            
                            @error('footer_facebook')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('Instagram URL') }}</label>
                            <input type="text" name="footer_instagram" class="form-control @error('footer_instagram') is-invalid @enderror" value="{{ old('footer_instagram', settings()['footer_instagram'] ?? '') }}" placeholder="https://instagram.com/yourpage" autocomplete="off">
                            
                            @error('footer_instagram')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('LinkedIn URL') }}</label>
                            <input type="text" name="footer_linkedin" class="form-control @error('footer_linkedin') is-invalid @enderror" value="{{ old('footer_linkedin', settings()['footer_linkedin'] ?? '') }}" placeholder="https://linkedin.com/company/yourpage" autocomplete="off">
                            
                            @error('footer_linkedin')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
