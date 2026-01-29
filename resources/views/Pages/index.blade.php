@extends('layouts.app')
@section('page-title')
    {{ __('Page') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('Page') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row d-flex justify-content-end g-2">
                        @can('create-page')
                            <div class="col-auto">
                                <a href="{{ route('pages.create') }}" class="btn btn-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Create Data Page Custom') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create Page') }}
                                </a>
                            </div>
                        @endcan
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable">
                            <thead>
                                <tr>
                                    <th>{{ __('#') }}</th>
                                    <th>{{ __('Name') }}</th>
                                    <th>{{ __('Enable') }}</th>
                                    @canany(['edit-page','delete-page','show-page'])
                                        <th>{{ __('Action') }}</th>
                                    @endcanany
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($Pages as $item)
                                    <tr>
                                        <td width="5%">{{ $loop->iteration }}</td>
                                        <td>{{ $item->title }} </td>
                                        <td>
                                            @if ($item->enabled == 1)
                                                <span class="d-inline badge text-bg-success">{{ __('Enable') }}</span>
                                            @else
                                                <span class="d-inline badge text-bg-danger">{{ __('Disable') }}</span>
                                            @endif
                                        </td>
                                        @canany(['edit-page','delete-page','show-page'])
                                            <td>
                                                <div class="cart-action">
                                                    <form action="{{ route('pages.destroy', $item->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')

                                                        @can('show-page')
                                                            <a  class="avtar avtar-xs btn-link-warning text-warning customModal" 
                                                                data-bs-toggle="tooltip"
                                                                data-size="xl" 
                                                                data-bs-original-title="{{ __('Show') }}"
                                                                href="{{ route('pages.show', $item->id) }}"
                                                                data-title="{{ __('Show Pages') }}">
                                                                <i data-feather="eye"></i>
                                                            </a>
                                                        @endcan

                                                        @can('edit-page')
                                                            <a  class="avtar avtar-xs btn-link-secondary text-secondary" 
                                                                data-bs-toggle="tooltip"
                                                                data-bs-original-title="{{ __('Edit') }}"
                                                                href="{{ route('pages.edit', $item->id) }}">
                                                                <i data-feather="edit"></i>
                                                            </a>
                                                        @endcan

                                                        @can('delete-page')
                                                            @if (!in_array($item->id, [1,2]))
                                                                <a href="#" class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" data-dialog-title="Are you sure you want to delete this record?" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Delete Pages') }}" data-dialog-text="This record cannot be restored after delete. Do you want to confirm?">
                                                                    <i data-feather="trash-2"></i>
                                                                </a>
                                                            @endif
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
