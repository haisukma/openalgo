@extends('layouts.app')

@section('page-title')
    {{ __('Edit Page') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('pages.index') }}">{{ __('List Pages') }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ __('Edit Page') }}</li>
    </ul>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <form action="{{ route('pages.update', $page->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="card-header d-flex justify-content-start align-items-center gap-2">
                    <a href="{{ route('pages.index') }}" class="btn btn-light">
                        {{ __('Back') }}
                    </a>
                    <button type="submit" class="btn btn-secondary">{{ __('Update') }}</button>
                </div>

                <div class="card-body">
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label for="title" class="form-label">Title</label>
                            <input  type="text" 
                                    id="title" 
                                    name="title" 
                                    class="form-control @error('title') is-invalid @enderror" 
                                    placeholder="Enter Title" 
                                    value="{{ old('title', $page->title) }}" 
                                    autocomplete="off" 
                                    autofocus>

                            @error('title')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-12">
                            <label class="form-label">Enabled Page</label>
                            <div class="form-check form-switch">
                                <input  class="form-check-input @error('enabled_page') is-invalid @enderror" 
                                        type="checkbox" 
                                        id="flexSwitchCheckChecked" 
                                        name="enabled_page" 
                                        value="1"
                                        {{ old('enabled_page', $page->enabled) ? 'checked' : '' }}>
                                <label class="form-check-label" for="flexSwitchCheckChecked"></label>
                            </div>

                            @error('enabled_page')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="form-group col-md-12">
                            <label for="classic-editor" class="form-label">Content</label>
                            <textarea   id="classic-editor" 
                                        name="content" 
                                        class="form-control @error('content') is-invalid @enderror"
                                        rows="5">{{ old('content', $page->content) }}</textarea>

                            @error('content')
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