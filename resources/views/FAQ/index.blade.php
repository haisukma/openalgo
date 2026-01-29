@extends('layouts.app')
@section('page-title')
    {{ __('Setting FAQ') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('FAQ') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="container-fluid">
            <div class="card">
                <div class="col-sm-12">
                    <form action="{{ route('FAQ.uploadImage') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="card-header d-flex justify-content-start align-items-center gap-2">
                            <button type="submit" class="btn btn-secondary">
                                <i class="ti ti-check"></i>
                                {{ __('Submit') }}
                            </button>
                        </div>
                        <div class="card-body pt-0">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="my-3">
                                        <label class="form-label">{{ __('Background Image FAQ') }}</label>
                                        <input type="file" name="faq_background_image" class="form-control @error('faq_background_image') is-invalid @enderror">

                                        @error('faq_background_image')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror

                                        @if(!empty(settings()['faq_background_image']))
                                            <img src="{{ asset('storage/' . settings()['faq_background_image']) }}" class="img-fluid rounded mt-2" style="max-height: 120px;">
                                        @else
                                            <img src="{{ asset('assets/images/dummy/faq/image.png') }}" class="img-fluid rounded mt-2" style="max-height: 120px;">
                                            <div class="form-text">{{ __('Current image is using dummy image') }}</div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('FAQ') }}</h5>
                        </div>
                        @can('create-faq')
                            <div class="col-auto">
                                <a href="{{ route('FAQ.create') }}" class="btn btn-secondary" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ __('Create New FAQ') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create FAQ') }}
                                </a>
                            </div>
                        @endcan
                    </div>
                </div>
                <div class="card-body">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable">
                            <thead>
                                <tr>
                                    <th>{{ __('Question') }}</th>
                                    <th>{{ __('Enable') }}</th>
                                    @canany(['edit-faq', 'delete-faq'])
                                        <th>{{ __('Action') }}</th>
                                    @endcanany
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($FAQs as $item)
                                    <tr>
                                        <td>{{ $item->question }} </td>
                                        <td>
                                            @if ($item->enabled == 1)
                                                <span class="d-inline badge text-bg-success">{{ __('Enable') }}</span>
                                            @else
                                                <span class="d-inline badge text-bg-danger">{{ __('Disable') }}</span>
                                            @endif
                                        </td>
                                        @canany(['edit-faq', 'delete-faq'])
                                            <td>
                                                <div class="cart-action">
                                                    <form action="{{ route('FAQ.destroy', $item->id) }}" method="POST" class="d-inline-block">
                                                        @csrf
                                                        @method('DELETE')

                                                        @can('edit-faq')
                                                            <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit FAQ') }}" href="{{ route('FAQ.edit', $item->id) }}" data-title="{{ __('Edit FAQ') }}">
                                                                <i data-feather="edit"></i>
                                                            </a>
                                                        @endcan

                                                        @can('delete-faq')
                                                            <a href="#" class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" data-dialog-title="Are you sure you want to delete this record?" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Delete Permanently FAQ') }}" data-dialog-text="This record cannot be restored after delete. Do you want to confirm?">
                                                                <i data-feather="trash-2"></i>
                                                            </a>
                                                        @endcan
                                                    </form>
                                                </div>
                                            </td>
                                        @endcanany
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
