@extends('layouts.app')

@section('styles')

@endsection

@section('page-title')
{{ __('Setting Our Service') }}
@endsection

@section('breadcrumb')
<ul class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Setting Our Service') }}</li>
</ul>
@endsection

@section('content')
<div class="row">
    <div class="card">
        <form action="{{ route('settings.our-service.store') }}" method="POST" enctype="multipart/form-data">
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
                            <label class="form-label">{{ __('Service Image') }}</label>
                            <input type="file" name="about_image" class="form-control">
                            
                            @if(!empty(settings()['about_image']))
                                <img src="{{ !empty(settings()['about_image']) ? asset('storage/' . settings()['about_image']) : asset('assets/images/dummy/our-service/image.png') }}" alt="About Image" class="img-fluid mt-2" style="max-height: 150px;">
                            @else
                                <img src="{{ asset('assets/images/dummy/our-service/image.png') }}" alt="About Image" class="img-fluid mt-2" style="max-height: 150px;">
                                <div class="form-text">{{ __('Current image is using dummy image') }}</div>
                            @endif

                            @error('about_image')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">{{ __('Subtitle') }}</label>
                            <input type="text" placeholder="Enter subtitle..." name="about_subtitle" class="form-control @error('about_subtitle') is-invalid @enderror" value="{{ old('about_subtitle', settings()['about_subtitle'] ?? '') }}" autocomplete="off" autocomplete="off">

                            @error('about_subtitle')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('Title') }}</label>
                            <input type="text" placeholder="Enter title..." name="about_title" class="form-control @error('about_title') is-invalid @enderror" value="{{ old('about_title', settings()['about_title'] ?? '') }}" autocomplete="off">

                            @error('about_title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('Description') }}</label>
                            <textarea placeholder="Enter description..." name="about_description" rows="4" class="form-control @error('about_description') is-invalid @enderror">{{ old('about_description', settings()['about_description'] ?? '') }}</textarea>

                            @error('about_description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                    </div>
                </div>
                <hr>
                <div class="mt-4">
                    <h5>{{ __('Service List Items') }}</h5>
                    <div id="about-items-wrapper">
                        @php
                            $itemsJson = settings()['about_items'] ?? '[]';
                            $items = is_string($itemsJson) ? json_decode($itemsJson, true) : $itemsJson;
                            if (!is_array($items)) {
                                $items = [];
                            }
                        @endphp

                        @foreach ($items as $index => $item)
                            <div class="item-group border p-3 rounded mb-3">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">{{ __('Title') }}</label>
                                        <input type="text" name="items[{{ $index }}][item_title]" class="form-control" value="{{ $item['item_title'] }}" placeholder="Enter title...">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">{{ __('Text') }}</label>
                                        <input type="text" name="items[{{ $index }}][item_text]" class="form-control" value="{{ $item['item_text'] }}" placeholder="Enter text...">
                                    </div>
                                </div>
                                <button type="button" class="btn btn-danger btn-sm remove-item">{{ __('Remove') }}</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" id="add-item" class="btn btn-primary btn-sm mt-2">
                        {{ __('Add New Item') }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
    let index = {{ isset($items) ? count($items) : 0 }};
    document.getElementById('add-item').addEventListener('click', function() {
        let wrapper = document.getElementById('about-items-wrapper');
        let html = `
            <div class="item-group border p-3 rounded mb-3">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" name="items[${index}][item_title]" class="form-control" placeholder="Enter title..." />
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Text</label>
                        <input type="text" name="items[${index}][item_text]" class="form-control" placeholder="Enter text..." />
                    </div>
                </div>

                <button type="button" class="btn btn-danger btn-sm remove-item">Remove</button>
            </div>`;
        wrapper.insertAdjacentHTML('beforeend', html);
        index++;
    });
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-item')) {
            e.target.closest('.item-group').remove();
        }
    });
</script>
@endpush