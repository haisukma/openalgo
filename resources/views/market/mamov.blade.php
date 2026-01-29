@extends('layouts.app')

@section('page-title')
    <h2>{{ __('Market Movers') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
    </li>
    <li class="breadcrumb-item" aria-current="page">
        {{ __('Market Movers') }}
    </li>
@endsection

@section('content')
@php
    $tab = $tab ?? 'default';
@endphp

<div class="container" style="padding-top: 30px;">
    <h5 class="mb-4">Market Movers</h5>

    <table id="marketTable" class="table table-striped">
        <thead>
            <tr>
                <th>Ticker</th>
                <th>Price</th>
                <th>Change</th>
                <th>Change %</th>
                <th>Volume</th>
                <th>After Hours</th>
                <th>Market Cap</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td>
                        @if (!empty($row['hasLink']))
                            <a href="{{ $row['link'] }}" target="_self">
                                {{ $row['ticker'] }}
                            </a>
                        @else
                            {{ $row['ticker'] }}
                        @endif
                    </td>

                    <td>{{ $row['price'] }}</td>

                    <td class="{{ $row['change_amount'] >= 0 ? 'text-success' : 'text-danger' }}">
                        {{ number_format($row['change_amount'], 2) }}
                    </td>

                    <td class="{{ $row['change_amount'] >= 0 ? 'text-success' : 'text-danger' }}">
                        {{ $row['change_pct'] }}
                    </td>

                    <!-- ✅ FIX: gunakan volume_raw untuk sorting -->
                    <td data-order="{{ $row['volume_raw'] }}">
                        {{ $row['volume'] }}
                    </td>

                    <td>{{ $row['afterhrs'] }}</td>
                    <td>{{ $row['marketcap'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="mt-2">
        <small>Last updated: {{ $lastUpdated }}</small>
    </p>
</div>

<link rel="stylesheet" href="{{ asset('css/jquery.dataTables.min.css') }}">
<link rel="stylesheet" href="{{ asset('css/responsive.dataTables.min.css') }}">

<script src="{{ asset('js/jquery-3.7.1.min.js') }}"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.6.1/js/dataTables.responsive.min.js"></script>

<script>
$(document).ready(function () {
    $('#marketTable').DataTable({
        responsive: true,
        pageLength: 10,
        ordering: true
    });
});
</script>
@endsection
