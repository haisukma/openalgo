@extends('layouts.app')

@section('page-title')
    {{ __('Edit FAQ') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('FAQ.index') }}">{{ __('List Page FAQ') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Edit FAQ') }}</li>
</ul>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <form action="{{ route('FAQ.update', $faq->id) }}" method="POST">
                @csrf
                @method('PUT')
                
                <div class="card-body">
                    <div class="row g-3">

                        <div class="col-md-12">
                            <label for="question" class="form-label">{{ __('Question') }}</label>
                            <input type="text" name="question" id="question" class="form-control @error('question') is-invalid @enderror" placeholder="{{ __('Enter Question') }}" value="{{ old('question', $faq->question) }}" autocomplete="off" autofocus>
                                @error('question')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                        </div>

                        <div class="col-md-12">
                            <label for="description" class="form-label">{{ __('Description') }}</label>
                            <textarea name="description" id="description" rows="5" class="form-control @error('description') is-invalid @enderror" placeholder="{{ __('Enter Description') }}" autocomplete="off">{{ old('description', $faq->description) }}</textarea>
                                @error('description')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                        </div>

                        <div class="col-md-12">
                            <label class="form-label">{{ __('Enabled FAQ') }}</label>
                            <div class="form-check form-switch">
                                <input type="checkbox" class="form-check-input @error('enabled') is-invalid @enderror" id="enabledSwitch" name="enabled" value="1" {{ old('enabled', $faq->enabled) ? 'checked' : '' }}>
                                <label class="form-check-label" for="enabledSwitch"></label>
                            </div>
                                @error('enabled')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                        </div>
                    </div>
                </div>

                <div class="card-footer d-flex justify-content-start align-items-center gap-2">
                    <a href="{{ route('FAQ.index') }}" class="btn btn-light">
                        {{ __('Back') }}
                    </a>
                    <button type="submit" class="btn btn-secondary btn-rounded">
                        {{ __('Update') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection