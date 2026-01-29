@extends('layouts.app')

@section('page-title')
    <h2>{{ __('Market Status') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Market Status') }}</li>
@endsection

@section('content')
<div class="card" style="--bs-card-bg: none;">
    <div class="card-body">
        @isset($error)
            <div class="alert alert-warning">
                {{ $error }}
            </div>
        @else
            <p><strong>Last Updated:</strong> {{ $time }}</p>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Region</th>
                            <th>Status</th>
                            <th>Market Type</th>
                            <th>Primary Exchanges</th>
                            <th>Local Open</th>
                            <th>Local Close</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($main_markets as $market)
                        <tr>
                            <td>{{ $market['region'] }}</td>
                            <td>
                                <span class="badge bg-{{ $market['current_status'] === 'open' ? 'success' : 'secondary' }}">
                                    {{ ucfirst($market['current_status']) }}
                                </span>
                            </td>
                            <td>{{ $market['market_type'] }}</td>
                            <td>{{ $market['primary_exchanges'] }}</td>
                            <td>{{ $market['local_open'] }}</td>
                            <td>{{ $market['local_close'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endisset
    </div>
</div>
@endsection