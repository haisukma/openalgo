@extends('layouts.app')

@section('styles')

@endsection

@section('page-title')
{{ __('Setting Banner') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Setting Banner') }}</li>
</ul>
@endsection

@section('content')
<div class="row">
    <div class="card">
        <form action="{{ route('settings.banner.store') }}" method="POST" enctype="multipart/form-data">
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
                            <label class="form-label">{{ __('Hero Title') }}</label>
                            <input type="text" name="hero_title" class="form-control @error('hero_title') is-invalid @enderror" value="{{ old('hero_title', $hero['hero_title'] ?? '') }}" placeholder="{{ __('Enter hero title') }}" autocomplete="off">

                            @error('hero_title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">{{ __('Hero Subtitle') }}</label>
                            <input type="text" name="hero_subtitle" class="form-control @error('hero_subtitle') is-invalid @enderror" value="{{ old('hero_subtitle', $hero['hero_subtitle'] ?? '') }}" placeholder="{{ __('Enter hero subtitle') }}" autocomplete="off">

                            @error('hero_subtitle')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">{{ __('Hero Description') }}</label>
                            <textarea name="hero_description" rows="3" class="form-control @error('hero_description') is-invalid @enderror" placeholder="{{ __('Enter hero description') }}" autocomplete="off">{{ old('hero_description', $hero['hero_description'] ?? '') }}</textarea>

                            @error('hero_description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('Button Get Started') }}</label>
                            <input type="text" name="button_get_started" class="form-control @error('button_get_started') is-invalid @enderror" value="{{ old('button_get_started', $hero['button_get_started'] ?? '') }}" placeholder="{{ __('Enter Button Get Started...') }}" autocomplete="off">

                            @error('button_get_started')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('Get Started URL') }}</label>
                            <input type="text" name="get_started_url" class="form-control @error('get_started_url') is-invalid @enderror" value="{{ old('get_started_url', $hero['get_started_url'] ?? '') }}" placeholder="{{ __('Enter Get Started URL') }}" autocomplete="off">

                            @error('get_started_url')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">{{ __('Button Download App') }}</label>
                            <input type="text" name="button_download_app" class="form-control @error('button_download_app') is-invalid @enderror" value="{{ old('button_download_app', $hero['button_download_app'] ?? '') }}" placeholder="{{ __('Enter Button Download App...') }}" autocomplete="off">

                            @error('button_download_app')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">{{ __('Download App URL') }}</label>
                            <input type="text" name="download_app_url" class="form-control @error('download_app_url') is-invalid @enderror" value="{{ old('download_app_url', $hero['download_app_url'] ?? '') }}" placeholder="{{ __('Enter Download App URL') }}" autocomplete="off">

                            @error('download_app_url')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">{{ __('Background Image') }}</label>
                            <input type="file" name="hero_background_image" class="form-control @error('hero_background_image') is-invalid @enderror">
                            

                            @error('hero_background_image')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            @if(!empty($hero['hero_background_image']))
                                <img src="{{ asset('storage/' . $hero['hero_background_image']) }}" class="img-fluid rounded mt-2" style="max-height: 120px;">
                            @else
                                <img src="{{ asset('assets/images/dummy/banner/background.jpg') }}" class="img-fluid rounded mt-2" style="max-height: 120px;">
                                <div class="form-text">{{ __('Current image is using dummy image') }}</div>
                            @endif
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">{{ __('Main Image') }}</label>
                            <input type="file" name="hero_main_image" class="form-control @error('hero_main_image') is-invalid @enderror">

                            @error('hero_main_image')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            @if(!empty($hero['hero_main_image']))
                                <img src="{{ asset('storage/' . $hero['hero_main_image']) }}" class="img-fluid rounded mt-2" style="max-height: 120px;">
                            @else
                                <img src="{{ asset('assets/images/dummy/banner/image.png') }}" class="img-fluid rounded mt-2" style="max-height: 120px;">
                                <div class="form-text">{{ __('Current image is using dummy image') }}</div>
                            @endif
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">{{ __('Mobile Image') }}</label>
                            <input type="file" name="hero_mobile_image" class="form-control @error('hero_mobile_image') is-invalid @enderror">

                            @error('hero_mobile_image')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            @if(!empty($hero['hero_mobile_image']))
                                <img src="{{ asset('storage/' . $hero['hero_mobile_image']) }}" class="img-fluid rounded mt-2" style="max-height: 120px;">
                            @else
                                <img src="{{ asset('assets/images/dummy/banner/mobile.png') }}" class="img-fluid rounded mt-2" style="max-height: 120px;">
                                <div class="form-text">{{ __('Current image is using dummy image') }}</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
