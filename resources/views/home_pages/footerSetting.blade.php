@extends('layouts.app')
@section('page-title')
    {{ __('System Settings') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('System Settings') }}</li>
@endsection
@php
    $profile = asset(Storage::url('upload/profile'));
    $settings = settings();
    $activeTab = session('tab', 'footer_column_1');
@endphp
@push('script-page')
    <script>
        $(document).ready(function() {
        });
    </script>
@endpush
@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-body">
                    <div class="row setting_page_cnt">
                        <div class="col-lg-4">
                            <ul class="nav flex-column nav-tabs account-tabs mb-3" id="myTab" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link {{ empty($activeTab) || $activeTab == 'footer_column_1' ? ' active ' : '' }}" id="profile-tab-1" data-bs-toggle="tab"
                                        href="#footer_column_1" role="tab" aria-selected="true">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <i class="ti-view-list me-2 f-20"></i>
                                            </div>
                                            <div class="flex-grow-1 ms-2">
                                                <h5 class="mb-0">{{ $settings['footer_column_1'] }}</h5>
                                                <small class="text-muted">{{ __('Footer Column 1 Settings') }}</small>
                                            </div>
                                        </div>
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a class="nav-link {{ empty($activeTab) || $activeTab == 'footer_column_2' ? ' active ' : '' }}" id="profile-tab-2" data-bs-toggle="tab" href="#footer_column_2"
                                        role="tab" aria-selected="true">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <i class="ti-view-list me-2 f-20"></i>
                                            </div>
                                            <div class="flex-grow-1 ms-2">
                                                <h5 class="mb-0">{{ $settings['footer_column_2'] }}</h5>
                                                <small class="text-muted">{{ __('Footer Column 2 Settings') }}</small>
                                            </div>
                                        </div>
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a class="nav-link {{ empty($activeTab) || $activeTab == 'footer_column_3' ? ' active ' : '' }}" id="profile-tab-3" data-bs-toggle="tab" href="#footer_column_3"
                                        role="tab" aria-selected="true">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <i class="ti-view-list me-2 f-20"></i>
                                            </div>
                                            <div class="flex-grow-1 ms-2">
                                                <h5 class="mb-0">{{ $settings['footer_column_3'] }}</h5>
                                                <small class="text-muted">{{ __('Footer Column 3 Settings') }}</small>
                                            </div>
                                        </div>
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a class="nav-link {{ empty($activeTab) || $activeTab == 'footer_column_4' ? ' active ' : '' }}" id="profile-tab-4" data-bs-toggle="tab" href="#footer_column_4"
                                        role="tab" aria-selected="true">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <i class="ti-view-list me-2 f-20"></i>
                                            </div>
                                            <div class="flex-grow-1 ms-2">
                                                <h5 class="mb-0">{{ $settings['footer_column_4'] }}</h5>
                                                <small class="text-muted">{{ __('Footer Column 4 Settings') }}</small>
                                            </div>
                                        </div>
                                    </a>
                                </li>
                            </ul>
                        </div>
                        <div class="col-lg-8">
                            @can('edit-footer')
                                <div class="tab-content">
                                    <div class="tab-pane fade {{ !empty($activeTab) && $activeTab == 'footer_column_1' ? 'show active' : '' }}" id="footer_column_1" role="tabpanel">
                                        <form action="{{ route('setting.footer', '1') }}" method="POST">
                                            @csrf
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="footer_column_1" class="form-label">{{ __('Name Page') }}</label>
                                                        <input type="text" name="footer_column_1" id="footer_column_1" value="{{ old('footer_column_1', $settings['footer_column_1'] ?? '') }}" class="form-control @error('footer_column_1') is-invalid @enderror" placeholder="{{ __('Enter your page') }}" auitocomplete="off" autofocus>

                                                        @error('footer_column_1')
                                                            <small class="text-danger">{{ $message }}</small>
                                                        @enderror
                                                    </div>
                                                </div>

                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="footer_column_1_pages" class="form-label">{{ __('Page') }}</label>
                                                        <select name="footer_column_1_pages[]" id="footer_column_1_pages" class="form-select basic-select @error('footer_column_1_pages') is-invalid @enderror" multiple>
                                                            @foreach ($pages as $id => $name)
                                                                <option value="{{ $id }}"
                                                                    {{ in_array($id, json_decode($settings['footer_column_1_pages'] ?? '[]', true)) ? 'selected' : '' }}>
                                                                    {{ $name }}
                                                                </option>
                                                            @endforeach
                                                        </select>

                                                        @error('footer_column_1_pages')
                                                            <small class="text-danger">{{ $message }}</small>
                                                        @enderror
                                                    </div>
                                                </div>

                                                <div class="col-md-12">
                                                    <div class="mb-3">
                                                        <label for="footer_column_1_enabled" class="form-label">{{ __('Footer Column 1 Enabled') }}</label>
                                                        <div class="form-check form-switch">
                                                            <input type="hidden" name="footer_column_1_enabled" value="inactive">
                                                            <input class="form-check-input @error('footer_column_1_enabled') is-invalid @enderror" type="checkbox" role="switch" id="footer_column_1_enabled" name="footer_column_1_enabled" value="active" {{ !empty($settings['footer_column_1_enabled']) && $settings['footer_column_1_enabled'] == 'active' ? 'checked' : '' }}>
                                                        </div>

                                                        @error('footer_column_1_enabled')
                                                            <small class="text-danger">{{ $message }}</small>
                                                        @enderror
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row mt-3">
                                                <div class="col-6"></div>
                                                <div class="col-6 text-end">
                                                    <input type="hidden" name="tab" value="footer_column_1">
                                                    <button type="submit" class="btn btn-secondary btn-rounded">{{ __('Save') }}</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>

                                    <div class="tab-pane fade {{ !empty($activeTab) && $activeTab == 'footer_column_2' ? 'show active' : '' }}" id="footer_column_2" role="tabpanel">
                                        <form action="{{ route('setting.footer', '2') }}" method="POST">
                                            @csrf
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="footer_column_2" class="form-label">{{ __('Name') }}</label>
                                                        <input type="text" name="footer_column_2" id="footer_column_2"
                                                            value="{{ old('footer_column_2', $settings['footer_column_2'] ?? '') }}"
                                                            class="form-control" placeholder="{{ __('Enter your name') }}" required>
                                                    </div>
                                                </div>

                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="footer_column_2_pages" class="form-label">{{ __('Page') }}</label>
                                                        <select name="footer_column_2_pages[]" id="footer_column_2_pages" class="form-select basic-select" multiple>
                                                            @foreach ($pages as $id => $name)
                                                                <option value="{{ $id }}"
                                                                    {{ in_array($id, json_decode($settings['footer_column_2_pages'] ?? '[]', true)) ? 'selected' : '' }}>
                                                                    {{ $name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>

                                                <div class="col-md-12">
                                                    <div class="mb-3">
                                                        <label for="footer_column_2_enabled" class="form-label">{{ __('Footer Column 2 Enabled') }}</label>
                                                        <div class="form-check form-switch">
                                                            <input type="hidden" name="footer_column_2_enabled" value="inactive">
                                                            <input class="form-check-input" type="checkbox" role="switch" id="footer_column_2_enabled" name="footer_column_2_enabled" value="active" {{ !empty($settings['footer_column_2_enabled']) && $settings['footer_column_2_enabled'] == 'active' ? 'checked' : '' }}>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row mt-3">
                                                <div class="col-6"></div>
                                                <div class="col-6 text-end">
                                                    <input type="hidden" name="tab" value="footer_column_2">
                                                    <button type="submit" class="btn btn-secondary btn-rounded">{{ __('Save') }}</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>

                                    <div class="tab-pane fade {{ !empty($activeTab) && $activeTab == 'footer_column_3' ? 'show active' : '' }}" id="footer_column_3" role="tabpanel">
                                        <form action="{{ route('setting.footer', '3') }}" method="POST">
                                            @csrf
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="footer_column_3" class="form-label">{{ __('Name') }}</label>
                                                        <input type="text" name="footer_column_3" id="footer_column_3"
                                                            value="{{ old('footer_column_3', $settings['footer_column_3'] ?? '') }}"
                                                            class="form-control" placeholder="{{ __('Enter your page') }}" required>
                                                    </div>
                                                </div>

                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="footer_column_3_pages" class="form-label">{{ __('Page') }}</label>
                                                        <select name="footer_column_3_pages[]" id="footer_column_3_pages" class="form-select basic-select" multiple>
                                                            @foreach ($pages as $id => $name)
                                                                <option value="{{ $id }}"
                                                                    {{ in_array($id, json_decode($settings['footer_column_3_pages'] ?? '[]', true)) ? 'selected' : '' }}>
                                                                    {{ $name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>

                                                <div class="col-md-12">
                                                    <div class="mb-3">
                                                        <label for="footer_column_3_enabled" class="form-label">{{ __('Footer Column 3 Enabled') }}</label>
                                                        <div class="form-check form-switch">
                                                            <input type="hidden" name="footer_column_3_enabled" value="inactive">
                                                            <input class="form-check-input" type="checkbox" role="switch" id="footer_column_3_enabled"
                                                                name="footer_column_3_enabled" value="active"
                                                                {{ !empty($settings['footer_column_3_enabled']) && $settings['footer_column_3_enabled'] == 'active' ? 'checked' : '' }}>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row mt-3">
                                                <div class="col-6"></div>
                                                <div class="col-6 text-end">
                                                    <input type="hidden" name="tab" value="footer_column_3">
                                                    <button type="submit" class="btn btn-secondary btn-rounded">{{ __('Save') }}</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>

                                    <div class="tab-pane fade {{ !empty($activeTab) && $activeTab == 'footer_column_4' ? 'show active' : '' }}" id="footer_column_4" role="tabpanel">
                                        <form action="{{ route('setting.footer', '4') }}" method="POST">
                                            @csrf
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="footer_column_4" class="form-label">{{ __('Name') }}</label>
                                                        <input type="text" name="footer_column_4" id="footer_column_4"
                                                            value="{{ old('footer_column_4', $settings['footer_column_4'] ?? '') }}"
                                                            class="form-control" placeholder="{{ __('Enter your name') }}" required>
                                                    </div>
                                                </div>

                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="footer_column_4_pages" class="form-label">{{ __('Page') }}</label>
                                                        <select name="footer_column_4_pages[]" id="footer_column_4_pages" class="form-select basic-select" multiple>
                                                            @foreach ($pages as $id => $name)
                                                                <option value="{{ $id }}"
                                                                    {{ in_array($id, json_decode($settings['footer_column_4_pages'] ?? '[]', true)) ? 'selected' : '' }}>
                                                                    {{ $name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>

                                                <div class="col-md-12">
                                                    <div class="mb-3">
                                                        <label for="footer_column_4_enabled" class="form-label">{{ __('Footer Column 4 Enabled') }}</label>
                                                        <div class="form-check form-switch">
                                                            <input type="hidden" name="footer_column_4_enabled" value="inactive">
                                                            <input class="form-check-input" type="checkbox" role="switch" id="footer_column_4_enabled"
                                                                name="footer_column_4_enabled" value="active"
                                                                {{ !empty($settings['footer_column_4_enabled']) && $settings['footer_column_4_enabled'] == 'active' ? 'checked' : '' }}>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row mt-3">
                                                <div class="col-6"></div>
                                                <div class="col-6 text-end">
                                                    <input type="hidden" name="tab" value="footer_column_4">
                                                    <button type="submit" class="btn btn-secondary btn-rounded">{{ __('Save') }}</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @endcan
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
