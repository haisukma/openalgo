@extends('layouts.app')
@php
    $profile = asset(Storage::url('upload/profile/'));
@endphp
@section('page-title')
    {{ __('User List') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
    </li>
    <li class="breadcrumb-item" aria-current="page">
        {{ __('Users') }}
    </li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2 justify-content-end">
                        @can('create-user')
                            <div class="col-auto">
                                <a href="{{ route('users.create') }}" 
                                class="btn btn-secondary customModal" 
                                data-size="lg"
                                data-title="{{ __('Create User') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create User') }}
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
                                    <th width="5%">{{ __('#') }}</th>
                                    <th>{{ __('User Profile') }}</th>
                                    <th>{{ __('Email') }}</th>
                                    <th>{{ __('Assign Role') }}</th>
                                    @canany(['edit-user', 'delete-user'])
                                        <th>{{ __('Action') }}</th>
                                    @endcanany
                                </tr>
                            </thead>
                            <tbody>
                                @php $loopIndex = 1; @endphp
                                @foreach ($users as $user)
                                    <tr>
                                        <td>{{ $loopIndex++ }}</td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0 wid-40">
                                                    <img class="img-radius img-fluid wid-40"
                                                        src="{{ $user->profile === 'avatar.png' || $user->profile === null ?  asset('assets/images/dummy/avatar.png') : asset('storage/' . $user->profile) }}"
                                                        alt="User image">
                                                </div>
                                                <div class="flex-grow-1 ms-3">
                                                    <h5 class="mb-1">
                                                        {{ $user->name }}

                                                    </h5>
                                                    <p class="text-muted f-12 mb-0">
                                                        {{ !empty($user->type) ? $user->type : '' }} </p>
                                                </div>
                                            </div>

                                        </td>

                                        <td>{{ $user->email }}</td>
                                        <td>{{ ucfirst($user->type) }}</td>
                                        @canany(['edit-user', 'delete-user'])
                                            <td>
                                                <form action="{{ route('users.destroy', $user->user_id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    
                                                        @can('impersonate-user')
                                                            @if($user->type !== 'root')
                                                                <a href="{{ route('impersonate', $user->id) }}" class="avtar avtar-xs btn-link-secondary text-primary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Continue as User') }}" data-title="{{ __('Continue as User') }}">
                                                                    <i data-feather="log-in"></i>
                                                                </a>
                                                            @endif
                                                        @endcan

                                                        @can('edit-user')
                                                            <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit User') }}" href="{{ route('users.edit', $user->user_id) }}" data-title="{{ __('Edit User') }}">
                                                                <i data-feather="edit"></i>
                                                            </a>
                                                        @endcan
                                                        
                                                        @can('delete-user')
                                                            @if(!$user->hasRole('root'))
                                                                <a href="#" class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Delete Permanently User') }}"
                                                                data-dialog-title="{{ __('Are you sure you want to delete this record?') }}"
                                                                data-dialog-text="{{ __('This record cannot be restored after delete. Do you want to confirm?') }}">
                                                                    <i data-feather="trash-2"></i>
                                                                </a>
                                                            @endif
                                                        @endcan
                                                </form>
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
