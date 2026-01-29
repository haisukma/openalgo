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
    $activeTab = session('tab', 'profile_tab_1');
@endphp
@push('script-page')
    <script>
        $('.location').on('click', '.location_list_remove', function() {
            if ($('.location_list').length > 1) {
                $(this).closest('.location_remove').remove();
            }
        });
        $('.location').on('click', '.location_clone', function() {
            var clonedlocation = $(this).closest('.location').find('.location_list').first().clone();
            clonedlocation.find('input[type="text"]').val('');
            $(this).closest('.location').find('.location_list_results').append(clonedlocation);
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
                                @foreach ($HomePage as $section_key => $section)
                                    @php
                                        $section->content_value = !empty($section->content_value)
                                            ? json_decode($section->content_value, true)
                                            : [];
                                    @endphp
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == 'profile_tab_'. $section->id  ? ' active ' : '' }}" id="profile-tab-{{ $section->id }}" data-bs-toggle="tab"
                                            href="#profile_tab_{{ $section->id }}" role="tab" aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti-view-list me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">
                                                        {{ !empty($section->content_value['name']) ? $section->content_value['name'] : $section->title }}
                                                    </h5>
                                                    <small class="text-muted"> {{ $section->title }}
                                                        {{ __('Section Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="col-lg-8">
                            @can('edit-home-page')
                                <div class="tab-content">
                                    @foreach ($HomePage as $section)
                                        <div class="tab-pane {{ empty($activeTab) || $activeTab == 'profile_tab_'. $section->id  ? ' active show ' : '' }}" id="profile_tab_{{ $section->id }}" role="tabpanel"
                                            aria-labelledby="footer_column_1">
                                            
                                            <form action="{{ route('homepage.update', $section->id) }}" method="POST" enctype="multipart/form-data">
                                                @csrf
                                                @method('PUT')
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="name" class="form-label">{{ __('Name') }}</label>
                                                            <input type="text" name="content_value[name]" class="form-control" placeholder="{{ __('Enter Section name') }}" 
                                                                value="{{ !empty($section->content_value['name']) ? $section->content_value['name'] : $section->title }}">
                                                        </div>
                                                    </div>
                                                    
                                                    @if ($section->section == 'Section 0')
                                                        <div class="col-md-6 form-group">
                                                            <label for="Menu_pages" class="form-label">{{ __('Menu Pages') }}</label>
                                                            <select name="content_value[menu_pages][]" class="form-control hidesearch" multiple>
                                                                @foreach($pages as $key => $value)
                                                                    @php
                                                                        $selected = in_array($key, $section->content_value['menu_pages'] ?? []) ? 'selected' : '';
                                                                    @endphp
                                                                    <option value="{{ $key }}" {{ $selected }}>{{ $value }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    @endif

                                                    @if ($section->section == 'Section 1')
                                                        <div class="col-md-6 form-group">
                                                            <label class="form-label">{{ __('Section Enabled') }}</label>
                                                            <div class="form-check form-switch">
                                                                <input type="hidden" name="content_value[section_enabled]" value="deactive">
                                                                <input type="checkbox" name="content_value[section_enabled]" value="active" 
                                                                    class="form-check-input" role="switch" id="section_enabled" 
                                                                    {{ !empty($section->content_value['section_enabled']) && $section->content_value['section_enabled'] == 'active' ? 'checked' : '' }}>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label for="title" class="form-label">{{ __('Title') }}</label>
                                                            <input type="text" name="content_value[title]" class="form-control" placeholder="{{ __('Enter Section name') }}" 
                                                                value="{{ !empty($section->content_value['title']) ? $section->content_value['title'] : '' }}">
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label for="sub_title" class="form-label">{{ __('Sub Title') }}</label>
                                                            <input type="text" name="content_value[sub_title]" class="form-control" placeholder="{{ __('Enter sub title') }}" 
                                                                value="{{ !empty($section->content_value['sub_title']) ? $section->content_value['sub_title'] : '' }}">
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label for="btn_name" class="form-label">{{ __('Button Name') }}</label>
                                                            <input type="text" name="content_value[btn_name]" class="form-control" placeholder="{{ __('Enter Button Name') }}" 
                                                                value="{{ !empty($section->content_value['btn_name']) ? $section->content_value['btn_name'] : '' }}">
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label for="btn_link" class="form-label">{{ __('Button Link') }}</label>
                                                            <input type="text" name="content_value[btn_link]" class="form-control" placeholder="{{ __('Enter Button Link') }}" 
                                                                value="{{ !empty($section->content_value['btn_link']) ? $section->content_value['btn_link'] : '' }}">
                                                        </div>
                                                        <div class="col-md-4 form-group">
                                                            <label for="section_footer_text" class="form-label">{{ __('Header Sub Text') }}</label>
                                                            <input type="text" name="content_value[section_footer_text]" class="form-control" placeholder="{{ __('Enter Footer Text') }}" 
                                                                value="{{ !empty($section->content_value['section_footer_text']) ? $section->content_value['section_footer_text'] : '' }}">
                                                        </div>
                                                        <div class="col-md-4 form-group">
                                                            <label for="section_footer_image" class="form-label">{{ __('Header Sub Image') }}</label>
                                                            @if(!empty($section->content_value['section_footer_image_path']))
                                                                <a href="{{ asset(Storage::url($section->content_value['section_footer_image_path'])) }}" target="_blank">
                                                                    <i class="ti ti-eye ms-2 f-15"></i>
                                                                </a>
                                                            @endif
                                                            <input type="file" name="content_value[section_footer_image]" class="form-control">
                                                        </div>
                                                        <div class="col-md-4 form-group">
                                                            <label for="section_main_image" class="form-label">{{ __('Main Image') }}</label>
                                                            @if(!empty($section->content_value['section_main_image_path']))
                                                                <a href="{{ asset(Storage::url($section->content_value['section_main_image_path'])) }}" target="_blank">
                                                                    <i class="ti ti-eye ms-2 f-15"></i>
                                                                </a>
                                                            @endif
                                                            <input type="file" name="content_value[section_main_image]" class="form-control">
                                                        </div>
                                                    @endif

                                                    @if ($section->section == 'Section 2')
                                                        <div class="col-md-6 form-group">
                                                            <label class="form-label">{{ __('Section Enabled') }}</label>
                                                            <div class="form-check form-switch">
                                                                <input type="hidden" name="content_value[section_enabled]" value="deactive">
                                                                <input type="checkbox" name="content_value[section_enabled]" value="active" 
                                                                    class="form-check-input" role="switch" id="section_enabled" 
                                                                    {{ !empty($section->content_value['section_enabled']) && $section->content_value['section_enabled'] == 'active' ? 'checked' : '' }}>
                                                            </div>
                                                        </div>
                                                        @for ($i = 1; $i <= 3; $i++)
                                                            <div class="col-md-4 form-group">
                                                                <label for="Box{{ $i }}_title" class="form-label">{{ $i . __(' Box Title') }}</label>
                                                                <input type="text" name="content_value[Box{{ $i }}_title]" class="form-control" placeholder="{{ __('Enter Box Name') }}" 
                                                                    value="{{ !empty($section->content_value['Box' . $i . '_title']) ? $section->content_value['Box' . $i . '_title'] : '' }}">
                                                            </div>
                                                            <div class="col-md-4 form-group">
                                                                <label for="Box{{ $i }}_number" class="form-label">{{ $i . __(' Box Number') }}</label>
                                                                <input type="text" name="content_value[Box{{ $i }}_number]" class="form-control" placeholder="{{ __('Enter Box Number') }}" 
                                                                    value="{{ !empty($section->content_value['Box' . $i . '_number']) ? $section->content_value['Box' . $i . '_number'] : '' }}">
                                                            </div>
                                                            <div class="col-md-4 form-group">
                                                                <label for="box{{ $i }}_number_image" class="form-label">{{ $i . __(' Box Image') }}</label>
                                                                @if(!empty($section->content_value['box_image_' . $i . '_path']))
                                                                    <a href="{{ asset(Storage::url($section->content_value['box_image_' . $i . '_path'])) }}" target="_blank">
                                                                        <i class="ti ti-eye ms-2 f-15"></i>
                                                                    </a>
                                                                @endif
                                                                <input type="file" name="content_value[box{{ $i }}_number_image]" class="form-control">
                                                            </div>
                                                        @endfor
                                                    @endif

                                                    @if ($section->section == 'Section 3')
                                                        <div class="col-md-6 form-group">
                                                            <label class="form-label">{{ __('Section Enabled') }}</label>
                                                            <div class="form-check form-switch">
                                                                <input type="hidden" name="content_value[section_enabled]" value="deactive">
                                                                <input type="checkbox" name="content_value[section_enabled]" value="active" 
                                                                    class="form-check-input" role="switch" id="section_enabled" 
                                                                    {{ !empty($section->content_value['section_enabled']) && $section->content_value['section_enabled'] == 'active' ? 'checked' : '' }}>
                                                            </div>
                                                        </div>
                                                        @for ($i = 1; $i <= 2; $i++)
                                                            <div class="col-md-6 form-group">
                                                                <label for="Box{{ $i }}_title" class="form-label">{{ $i . __(' Box Title') }}</label>
                                                                <input type="text" name="content_value[Box{{ $i }}_title]" class="form-control" placeholder="{{ __('Enter Box Name') }}" 
                                                                    value="{{ !empty($section->content_value['Box' . $i . '_title']) ? $section->content_value['Box' . $i . '_title'] : '' }}">
                                                            </div>
                                                            <div class="col-md-6 form-group">
                                                                <label for="Box{{ $i }}_image" class="form-label">{{ __(' Box image') }}</label>
                                                                @if(!empty($section->content_value['Box' . $i . '_image_path']))
                                                                    <a href="{{ asset(Storage::url($section->content_value['Box' . $i . '_image_path'])) }}" target="_blank">
                                                                        <i class="ti ti-eye ms-2 f-15"></i>
                                                                    </a>
                                                                @endif
                                                                <input type="file" name="content_value[Box{{ $i }}_image]" class="form-control">
                                                            </div>
                                                            <div class="col-md-12 form-group">
                                                                <label for="Box{{ $i }}_info" class="form-label">{{ $i . __(' Box info') }}</label>
                                                                <input type="text" name="content_value[Box{{ $i }}_info]" class="form-control" placeholder="{{ __('Enter Box info') }}" 
                                                                    value="{{ !empty($section->content_value['Box' . $i . '_info']) ? $section->content_value['Box' . $i . '_info'] : '' }}">
                                                            </div>
                                                            <div class="col-md-12 form-group location">
                                                                @if (!empty($section->content_value['Box' . $i . '_list']))
                                                                    @foreach ($section->content_value['Box' . $i . '_list'] as $Box_list_key => $Box_list)
                                                                        <div class="row location_list location_remove">
                                                                            <div class="col-md-11 form-group">
                                                                                <label for="Box{{ $i }}_list" class="form-label">{{ __('Point') }}</label>
                                                                                <input type="text" name="content_value[Box{{ $i }}_list][]" class="form-control" placeholder="{{ __('Enter date') }}" 
                                                                                    value="{{ $Box_list }}">
                                                                            </div>
                                                                            <div class="col-md-1 form-group m-auto">
                                                                                <a href="javascript:void(0)" class="bg-danger text-white location_list_remove btn btn-md">
                                                                                    <i class="ti ti-trash"></i>
                                                                                </a>
                                                                            </div>
                                                                        </div>
                                                                    @endforeach
                                                                @else
                                                                    <div class="row location_list location_remove">
                                                                        <div class="col-md-11 form-group">
                                                                            <label for="Box{{ $i }}_list" class="form-label">{{ __('Point') }}</label>
                                                                            <input type="text" name="content_value[Box{{ $i }}_list][]" class="form-control" placeholder="{{ __('Enter date') }}">
                                                                        </div>
                                                                        <div class="col-md-1 form-group m-auto">
                                                                            <a href="javascript:void(0)" class="bg-danger text-white location_list_remove btn btn-md">
                                                                                <i class="ti ti-trash"></i>
                                                                            </a>
                                                                        </div>
                                                                    </div>
                                                                @endif

                                                                <div class="location_list_results"></div>
                                                                <div class="row">
                                                                    <div class="col-sm-12">
                                                                        <a href="javascript:void(0)" class="btn btn-secondary btn-xs location_clone">
                                                                            <i class="ti ti-plus"></i>
                                                                        </a>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endfor
                                                    @endif

                                                    @if ($section->section == 'Section 4')
                                                        <div class="col-md-6 form-group">
                                                            <label class="form-label">{{ __('Section Enabled') }}</label>
                                                            <div class="form-check form-switch">
                                                                <input type="hidden" name="content_value[section_enabled]" value="deactive">
                                                                <input type="checkbox" name="content_value[section_enabled]" value="active" 
                                                                    class="form-check-input" role="switch" id="section_enabled" 
                                                                    {{ !empty($section->content_value['section_enabled']) && $section->content_value['section_enabled'] == 'active' ? 'checked' : '' }}>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label for="Sec4_title" class="form-label">{{ __('Main Title') }}</label>
                                                            <input type="text" name="content_value[Sec4_title]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                value="{{ !empty($section->content_value['Sec4_title']) ? $section->content_value['Sec4_title'] : '' }}">
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label for="Sec4_info" class="form-label">{{ __('Main Info') }}</label>
                                                            <input type="text" name="content_value[Sec4_info]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                value="{{ !empty($section->content_value['Sec4_info']) ? $section->content_value['Sec4_info'] : '' }}">
                                                        </div>
                                                        @for ($is4 = 1; $is4 <= 6; $is4++)
                                                            <div class="col-md-5 form-group">
                                                                <label for="Sec4_box{{ $is4 }}_title" class="form-label">{{ __('Title') }}</label>
                                                                <input type="text" name="content_value[Sec4_box{{ $is4 }}_title]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                    value="{{ !empty($section->content_value['Sec4_box' . $is4 . '_title']) ? $section->content_value['Sec4_box' . $is4 . '_title'] : '' }}">
                                                            </div>
                                                            <div class="col-md-5 form-group">
                                                                <label for="Sec4_box{{ $is4 }}_image" class="form-label">{{ __('Image') }}</label>
                                                                @if(!empty($section->content_value['Sec4_box' . $is4 . '_image_path']))
                                                                    <a href="{{ asset(Storage::url($section->content_value['Sec4_box' . $is4 . '_image_path'])) }}" target="_blank">
                                                                        <i class="ti ti-eye ms-2 f-15"></i>
                                                                    </a>
                                                                @endif
                                                                <input type="file" name="content_value[Sec4_box{{ $is4 }}_image]" class="form-control">
                                                            </div>
                                                            <div class="col-md-2 form-group">
                                                                <label class="form-label">{{ __('Enabled') }}</label>
                                                                <div class="form-check form-switch">
                                                                    <input type="hidden" name="content_value[Sec4_box{{ $is4 }}_enabled]" value="deactive">
                                                                    <input type="checkbox" name="content_value[Sec4_box{{ $is4 }}_enabled]" value="active" 
                                                                        class="form-check-input" role="switch" 
                                                                        {{ !empty($section->content_value['Sec4_box' . $is4 . '_enabled']) && $section->content_value['Sec4_box' . $is4 . '_enabled'] == 'active' ? 'checked' : '' }}>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-12 form-group">
                                                                <label for="Sec4_box{{ $is4 }}_info" class="form-label">{{ __('Info') }}</label>
                                                                <input type="text" name="content_value[Sec4_box{{ $is4 }}_info]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                    value="{{ !empty($section->content_value['Sec4_box' . $is4 . '_info']) ? $section->content_value['Sec4_box' . $is4 . '_info'] : '' }}">
                                                            </div>
                                                        @endfor
                                                    @endif

                                                    @if ($section->section == 'Section 5')
                                                        <div class="col-md-6 form-group">
                                                            <label class="form-label">{{ __('Section Enabled') }}</label>
                                                            <div class="form-check form-switch">
                                                                <input type="hidden" name="content_value[section_enabled]" value="deactive">
                                                                <input type="checkbox" name="content_value[section_enabled]" value="active" 
                                                                    class="form-check-input" role="switch" id="section_enabled" 
                                                                    {{ !empty($section->content_value['section_enabled']) && $section->content_value['section_enabled'] == 'active' ? 'checked' : '' }}>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label for="Sec5_title" class="form-label">{{ __('Main Title') }}</label>
                                                            <input type="text" name="content_value[Sec5_title]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                value="{{ !empty($section->content_value['Sec5_title']) ? $section->content_value['Sec5_title'] : '' }}">
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label for="Sec5_info" class="form-label">{{ __('Main Info') }}</label>
                                                            <input type="text" name="content_value[Sec5_info]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                value="{{ !empty($section->content_value['Sec5_info']) ? $section->content_value['Sec5_info'] : '' }}">
                                                        </div>
                                                    @endif

                                                    @if ($section->section == 'Section 6')
                                                        <div class="col-md-6 form-group">
                                                            <label class="form-label">{{ __('Section Enabled') }}</label>
                                                            <div class="form-check form-switch">
                                                                <input type="hidden" name="content_value[section_enabled]" value="deactive">
                                                                <input type="checkbox" name="content_value[section_enabled]" value="active" 
                                                                    class="form-check-input" role="switch" id="section_enabled" 
                                                                    {{ !empty($section->content_value['section_enabled']) && $section->content_value['section_enabled'] == 'active' ? 'checked' : '' }}>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label for="Sec6_title" class="form-label">{{ __('Main Title') }}</label>
                                                            <input type="text" name="content_value[Sec6_title]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                value="{{ !empty($section->content_value['Sec6_title']) ? $section->content_value['Sec6_title'] : '' }}">
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label for="Sec6_info" class="form-label">{{ __('Main Info') }}</label>
                                                            <input type="text" name="content_value[Sec6_info]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                value="{{ !empty($section->content_value['Sec6_info']) ? $section->content_value['Sec6_info'] : '' }}">
                                                        </div>

                                                        <div class="col-md-12 form-group location">
                                                            @if (!empty($section->content_value['Sec6_Box_title']))
                                                                @foreach ($section->content_value['Sec6_Box_title'] as $Box_title_key => $Box_title)
                                                                    <div class="row location_list location_remove">
                                                                        <div class="col-md-4 form-group">
                                                                            <label for="Sec6_Box_title" class="form-label">{{ __('Title') }}</label>
                                                                            <input type="text" name="content_value[Sec6_Box_title][]" class="form-control" placeholder="{{ __('Enter date') }}" 
                                                                                value="{{ $Box_title }}">
                                                                        </div>
                                                                        <div class="col-md-4 form-group">
                                                                            <label for="Sec6_Box_subtitle" class="form-label">{{ __('Sub Title') }}</label>
                                                                            <input type="text" name="content_value[Sec6_Box_subtitle][]" class="form-control" placeholder="{{ __('Enter date') }}" 
                                                                                value="{{ !empty($section->content_value['Sec6_Box_subtitle'][$Box_title_key]) ? $section->content_value['Sec6_Box_subtitle'][$Box_title_key] : '' }}">
                                                                        </div>
                                                                        <div class="col-md-3 form-group">
                                                                            <label for="Sec6_box_image" class="form-label">{{ __('Image') }}</label>
                                                                            @if(!empty($section->content_value['Sec6_box' . $Box_title_key . '_image_path']))
                                                                                <a href="{{ asset(Storage::url($section->content_value['Sec6_box' . $Box_title_key . '_image_path'])) }}" target="_blank">
                                                                                    <i class="ti ti-eye ms-2 f-15"></i>
                                                                                </a>
                                                                            @endif
                                                                            <input type="file" name="content_value[Sec6_box_image][]" class="form-control">
                                                                        </div>
                                                                        <div class="col-md-1 form-group m-auto">
                                                                            <a href="javascript:void(0)" class="bg-danger text-white location_list_remove btn btn-md">
                                                                                <i class="ti ti-trash"></i>
                                                                            </a>
                                                                        </div>
                                                                    </div>
                                                                @endforeach
                                                            @else
                                                                <div class="row location_list location_remove">
                                                                    <div class="col-md-4 form-group">
                                                                        <label for="Sec6_Box_title" class="form-label">{{ __('Title') }}</label>
                                                                        <input type="text" name="content_value[Sec6_Box_title][]" class="form-control" placeholder="{{ __('Enter date') }}">
                                                                    </div>
                                                                    <div class="col-md-4 form-group">
                                                                        <label for="Sec6_Box_subtitle" class="form-label">{{ __('Sub Title') }}</label>
                                                                        <input type="text" name="content_value[Sec6_Box_subtitle][]" class="form-control" placeholder="{{ __('Enter date') }}">
                                                                    </div>
                                                                    <div class="col-md-3 form-group">
                                                                        <label for="Sec6_box_image" class="form-label">{{ __('Image') }}</label>
                                                                        <input type="file" name="content_value[Sec6_box_image][]" class="form-control">
                                                                    </div>
                                                                    <div class="col-md-1 form-group m-auto">
                                                                        <a href="javascript:void(0)" class="bg-danger text-white location_list_remove btn btn-md">
                                                                            <i class="ti ti-trash"></i>
                                                                        </a>
                                                                    </div>
                                                                </div>
                                                            @endif

                                                            <div class="location_list_results"></div>
                                                            <div class="row">
                                                                <div class="col-sm-12">
                                                                    <a href="javascript:void(0)" class="btn btn-secondary btn-xs location_clone">
                                                                        <i class="ti ti-plus"></i>
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endif

                                                    @if ($section->section == 'Section 7')
                                                        <div class="col-md-6 form-group">
                                                            <label class="form-label">{{ __('Section Enabled') }}</label>
                                                            <div class="form-check form-switch">
                                                                <input type="hidden" name="content_value[section_enabled]" value="deactive">
                                                                <input type="checkbox" name="content_value[section_enabled]" value="active" 
                                                                    class="form-check-input" role="switch" id="section_enabled" 
                                                                    {{ !empty($section->content_value['section_enabled']) && $section->content_value['section_enabled'] == 'active' ? 'checked' : '' }}>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label for="Sec7_title" class="form-label">{{ __('Main Title') }}</label>
                                                            <input type="text" name="content_value[Sec7_title]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                value="{{ !empty($section->content_value['Sec7_title']) ? $section->content_value['Sec7_title'] : '' }}">
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label for="Sec7_info" class="form-label">{{ __('Main Info') }}</label>
                                                            <input type="text" name="content_value[Sec7_info]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                value="{{ !empty($section->content_value['Sec7_info']) ? $section->content_value['Sec7_info'] : '' }}">
                                                        </div>
                                                        @for ($is7 = 1; $is7 <= 8; $is7++)
                                                            <div class="col-md-4 form-group">
                                                                <label for="Sec7_box{{ $is7 }}_name" class="form-label">{{ __('Name') }}</label>
                                                                <input type="text" name="content_value[Sec7_box{{ $is7 }}_name]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                    value="{{ !empty($section->content_value['Sec7_box' . $is7 . '_name']) ? $section->content_value['Sec7_box' . $is7 . '_name'] : '' }}">
                                                            </div>
                                                            <div class="col-md-4 form-group">
                                                                <label for="Sec7_box{{ $is7 }}_tag" class="form-label">{{ __('Tag') }}</label>
                                                                <input type="text" name="content_value[Sec7_box{{ $is7 }}_tag]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                    value="{{ !empty($section->content_value['Sec7_box' . $is7 . '_tag']) ? $section->content_value['Sec7_box' . $is7 . '_tag'] : '' }}">
                                                            </div>
                                                            <div class="col-md-3 form-group">
                                                                <label for="Sec7_box{{ $is7 }}_image" class="form-label">{{ __('Image') }}</label>
                                                                @if(!empty($section->content_value['Sec7_box' . $is7 . '_image_path']))
                                                                    <a href="{{ asset(Storage::url($section->content_value['Sec7_box' . $is7 . '_image_path'])) }}" target="_blank">
                                                                        <i class="ti ti-eye ms-2 f-15"></i>
                                                                    </a>
                                                                @endif
                                                                <input type="file" name="content_value[Sec7_box{{ $is7 }}_image]" class="form-control">
                                                            </div>
                                                            <div class="col-md-1 form-group">
                                                                <label class="form-label">{{ __('Enabled') }}</label>
                                                                <div class="form-check form-switch">
                                                                    <input type="hidden" name="content_value[Sec7_box{{ $is7 }}_Enabled]" value="deactive">
                                                                    <input type="checkbox" name="content_value[Sec7_box{{ $is7 }}_Enabled]" value="active" 
                                                                        class="form-check-input" role="switch" 
                                                                        {{ !empty($section->content_value['Sec7_box' . $is7 . '_Enabled']) && $section->content_value['Sec7_box' . $is7 . '_Enabled'] == 'active' ? 'checked' : '' }}>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-12 form-group">
                                                                <label for="Sec7_box{{ $is7 }}_review" class="form-label">{{ __('Review') }}</label>
                                                                <input type="text" name="content_value[Sec7_box{{ $is7 }}_review]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                    value="{{ !empty($section->content_value['Sec7_box' . $is7 . '_review']) ? $section->content_value['Sec7_box' . $is7 . '_review'] : '' }}">
                                                            </div>
                                                        @endfor
                                                    @endif

                                                    @if ($section->section == 'Section 8')
                                                        <div class="col-md-6 form-group">
                                                            <label class="form-label">{{ __('Section Enabled') }}</label>
                                                            <div class="form-check form-switch">
                                                                <input type="hidden" name="content_value[section_enabled]" value="deactive">
                                                                <input type="checkbox" name="content_value[section_enabled]" value="active" 
                                                                    class="form-check-input" role="switch" id="section_enabled" 
                                                                    {{ !empty($section->content_value['section_enabled']) && $section->content_value['section_enabled'] == 'active' ? 'checked' : '' }}>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-12 form-group">
                                                            <label for="Sec8_title" class="form-label">{{ __('Main Title') }}</label>
                                                            <input type="text" name="content_value[Sec8_title]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                value="{{ !empty($section->content_value['Sec8_title']) ? $section->content_value['Sec8_title'] : '' }}">
                                                        </div>
                                                        @for ($is8 = 1; $is8 <= 8; $is8++)
                                                            <div class="col-md-6 form-group">
                                                                <label for="Sec8_box{{ $is8 }}_info" class="form-label">{{ __('Main Info') }}</label>
                                                                <input type="text" name="content_value[Sec8_box{{ $is8 }}_info]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                    value="{{ !empty($section->content_value['Sec8_box' . $is8 . '_info']) ? $section->content_value['Sec8_box' . $is8 . '_info'] : '' }}">
                                                            </div>
                                                        @endfor
                                                    @endif

                                                    @if ($section->section == 'Section 9')
                                                        <div class="col-md-6 form-group">
                                                            <label class="form-label">{{ __('Section Enabled') }}</label>
                                                            <div class="form-check form-switch">
                                                                <input type="hidden" name="content_value[section_enabled]" value="deactive">
                                                                <input type="checkbox" name="content_value[section_enabled]" value="active" 
                                                                    class="form-check-input" role="switch" id="section_enabled" 
                                                                    {{ !empty($section->content_value['section_enabled']) && $section->content_value['section_enabled'] == 'active' ? 'checked' : '' }}>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label for="Sec9_title" class="form-label">{{ __('Main Title') }}</label>
                                                            <input type="text" name="content_value[Sec9_title]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                value="{{ !empty($section->content_value['Sec9_title']) ? $section->content_value['Sec9_title'] : '' }}">
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label for="Sec9_info" class="form-label">{{ __('Main Info') }}</label>
                                                            <input type="text" name="content_value[Sec9_info]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                value="{{ !empty($section->content_value['Sec9_info']) ? $section->content_value['Sec9_info'] : '' }}">
                                                        </div>
                                                    @endif

                                                    @if ($section->section == 'Section 10')
                                                        <div class="col-md-6 form-group">
                                                            <label class="form-label">{{ __('Section Enabled') }}</label>
                                                            <div class="form-check form-switch">
                                                                <input type="hidden" name="content_value[section_enabled]" value="deactive">
                                                                <input type="checkbox" name="content_value[section_enabled]" value="active" 
                                                                    class="form-check-input" role="switch" id="section_enabled" 
                                                                    {{ !empty($section->content_value['section_enabled']) && $section->content_value['section_enabled'] == 'active' ? 'checked' : '' }}>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label for="Sec10_title" class="form-label">{{ __('Main Title') }}</label>
                                                            <input type="text" name="content_value[Sec10_title]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                value="{{ !empty($section->content_value['Sec10_title']) ? $section->content_value['Sec10_title'] : '' }}">
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label for="Sec10_info" class="form-label">{{ __('Main Info') }}</label>
                                                            <input type="text" name="content_value[Sec10_info]" class="form-control" placeholder="{{ __('Enter Data') }}" 
                                                                value="{{ !empty($section->content_value['Sec10_info']) ? $section->content_value['Sec10_info'] : '' }}">
                                                        </div>
                                                    @endif
                                                </div>

                                                <div class="row mt-3">
                                                    <div class="col-6"></div>
                                                    <div class="col-6 text-end">
                                                        <input type="hidden" name="tab" value="profile_tab_{{ $section->id }}">
                                                        <button type="submit" class="btn btn-secondary btn-rounded">{{ __('Save') }}</button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    @endforeach
                                </div>
                            @endcan
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
