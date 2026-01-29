@extends('layouts.app')

<style>
    /* Tab default */
    .nav-tabs .nav-link {
        color: #495057; /* warna teks default */
    }

    /* Tab aktif */
    .nav-tabs .nav-link.active,
    .nav-tabs .nav-item.show .nav-link {
        background-color: #198754 !important; /* hijau bootstrap */
        color: #fff !important;
        font-weight: bold;
        border-color: #198754 #198754 #fff !important;
    }

    /* Hover */
    .nav-tabs .nav-link:hover {
        background-color: #e9ecef;
        color: #198754 !important;
    }
</style>

@section('content')
<div class="container">
    <h1>📈 Market Movers</h1>

    {{-- Tombol Refresh --}}
    <div class="mb-3">
        <a href="{{ url('/market/refresh') }}" class="btn btn-primary">
            🔄 Refresh Data
        </a>
    </div>

    @if(isset($error))
        <div class="alert alert-danger">{{ $error }}</div>
    @else

    {{-- Tabs --}}
    <ul class="nav nav-tabs" id="marketTabs" role="tablist">
        <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#gainers">Gainers</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#losers">Losers</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#active">Active</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#high">52-Week High</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#low">52-Week Low</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#unusual">Unusual Volume</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#afterhours">After Hours</a></li>

    </ul>

    {{-- Tab Content --}}
    <div class="tab-content mt-3">
        @foreach ([
            'gainers' => $gainers,
            'losers' => $losers,
            'active' => $active,
            'high' => $weekHigh,
            'low' => $weekLow,
            'unusual' => $unusual
        ] as $tab => $stocks)
            <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="{{ $tab }}">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Symbol</th>
                            <th>Price</th>
                            <th>% Change</th>
                            <th>Volume</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($stocks as $stock)
                            @php
                                $change = isset($stock['change_percentage']) 
                                    ? floatval(str_replace('%', '', $stock['change_percentage'])) 
                                    : null;
                                $changeClass = $change > 0 ? 'text-success fw-bold' : ($change < 0 ? 'text-danger fw-bold' : 'text-secondary');
                                $icon = $change > 0 
                                    ? '<i class="bi bi-arrow-up"></i>' 
                                    : ($change < 0 
                                        ? '<i class="bi bi-arrow-down"></i>' 
                                        : '<i class="bi bi-dash"></i>');
                            @endphp
                            <tr>
                                <td>{{ $stock['ticker'] ?? '-' }}</td>
                                <td>{{ $stock['price'] ?? '-' }}</td>
                                <td class="{{ $changeClass }}">
                                    {!! $icon !!} {{ $stock['change_percentage'] ?? '-' }}
                                </td>
                                <td>{{ number_format($stock['volume'] ?? 0) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center">Tidak ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endforeach
        <div class="tab-pane fade" id="afterhours">
    <h5>After Hours Gainers</h5>
    <table class="table table-striped table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th>Symbol</th>
                <th>Price</th>
                <th>% Change</th>
                <th>Volume</th>
            </tr>
        </thead>
        <tbody>
            @forelse($afterHours['gainers'] ?? [] as $stock)
                @php
                    $change = isset($stock['change_percentage']) 
                        ? floatval(str_replace('%', '', $stock['change_percentage'])) 
                        : null;
                    $changeClass = $change > 0 ? 'text-success fw-bold' : ($change < 0 ? 'text-danger fw-bold' : 'text-secondary');
                    $icon = $change > 0 
                        ? '<i class="bi bi-arrow-up"></i>' 
                        : ($change < 0 
                            ? '<i class="bi bi-arrow-down"></i>' 
                            : '<i class="bi bi-dash"></i>');
                @endphp
                <tr>
                    <td>{{ $stock['ticker'] ?? '-' }}</td>
                    <td>{{ $stock['price'] ?? '-' }}</td>
                    <td class="{{ $changeClass }}">
                        {!! $icon !!} {{ $stock['change_percentage'] ?? '-' }}
                    </td>
                    <td>{{ number_format($stock['volume'] ?? 0) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center">Tidak ada gainers after-hours.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h5 class="mt-4">After Hours Losers</h5>
    <table class="table table-striped table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th>Symbol</th>
                <th>Price</th>
                <th>% Change</th>
                <th>Volume</th>
            </tr>
        </thead>
        <tbody>
            @forelse($afterHours['losers'] ?? [] as $stock)
                @php
                    $change = isset($stock['change_percentage']) 
                        ? floatval(str_replace('%', '', $stock['change_percentage'])) 
                        : null;
                    $changeClass = $change > 0 ? 'text-success fw-bold' : ($change < 0 ? 'text-danger fw-bold' : 'text-secondary');
                    $icon = $change > 0 
                        ? '<i class="bi bi-arrow-up"></i>' 
                        : ($change < 0 
                            ? '<i class="bi bi-arrow-down"></i>' 
                            : '<i class="bi bi-dash"></i>');
                @endphp
                <tr>
                    <td>{{ $stock['ticker'] ?? '-' }}</td>
                    <td>{{ $stock['price'] ?? '-' }}</td>
                    <td class="{{ $changeClass }}">
                        {!! $icon !!} {{ $stock['change_percentage'] ?? '-' }}
                    </td>
                    <td>{{ number_format($stock['volume'] ?? 0) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center">Tidak ada losers after-hours.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

                                        
    </div>

    @endif
</div>
@endsection
