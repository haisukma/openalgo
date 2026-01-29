@php
use Illuminate\Support\Str;
@endphp

@extends('layouts.app')

@section('page-title')
    <h2>{{ __('Historical Earnings') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Historical Earnings') }}</li>
@endsection


@section('content')
<div class="card" style="--bs-card-bg: none;">
    <div class="card-body">
       

        <form method="GET" class="mb-3">
            <label for="symbol" class="form-label">Type Ticker:</label>
            <input type="text" name="symbol" id="symbol" class="form-control" value="{{ $symbol }}">
            <button class="btn btn-primary mt-2">Display</button>
        </form>

        @isset($error)
            <div class="alert alert-danger">
                {{ $error }}

                @if (Str::contains($error, 'run out of API credits'))
                    <br>
                    <small>
                        You have exceeded your API quota per minute. Please wait a moment or
                        <a href="https://twelvedata.com/pricing" target="_blank" class="alert-link">upgrade your Package</a> to get more.
                    </small>
                @endif
            </div>
        @endisset

        @if(!empty($earnings))
            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>EPS Estimate</th>
                            <th>EPS Actual</th>
                            <th>Revenue Estimate</th>
                            <th>Revenue Actual</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($earnings as $item)
                            <tr>
                                <td>{{ $item['date'] }}</td>
                                <td>{{ $item['eps_estimate'] ?? '-' }}</td>
                                <td>{{ $item['eps_actual'] ?? '-' }}</td>
                                <td>{{ $item['revenue_estimate'] ?? '-' }}</td>
                                <td>{{ $item['revenue_actual'] ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @elseif(empty($error))
            <p class="text-muted">Tidak ada data earnings untuk simbol ini.</p>
        @endif
    </div>
</div>
@endsection
