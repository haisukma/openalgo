{{-- @php
    $sym = $symbol ?? request()->route('symbol');
@endphp
<div class="mb-3">
    <a class="btn btn-sm {{ ($active_tab ?? '') === 'statistics' ? 'btn-primary' : 'btn-outline-secondary' }}"
        href="{{ route('company.statistics.show', $sym) }}">Statistics</a>
    <a class="btn btn-sm {{ ($active_tab ?? '') === 'marketcap' ? 'btn-primary' : 'btn-outline-secondary' }}"
        href="{{ route('company.marketcap.show', $sym) }}">Market Cap</a>
    <a class="btn btn-sm {{ ($active_tab ?? '') === 'revenue' ? 'btn-primary' : 'btn-outline-secondary' }}"
        href="{{ route('company.revenue.show', $sym) }}">Revenue</a>
</div> --}}


@php
    $sym = $symbol ?? request()->route('symbol');
    $activeTab = $active_tab ?? '';
@endphp

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item">
        <a class="nav-link {{ $activeTab === 'statistics' ? 'active' : '' }}"
            href="{{ route('company.statistics.show', $sym) }}">
            Statistics
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $activeTab === 'marketcap' ? 'active' : '' }}"
            href="{{ route('company.marketcap.show', $sym) }}">
            Market Cap
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $activeTab === 'revenue' ? 'active' : '' }}"
            href="{{ route('company.revenue.show', $sym) }}">
            Revenue
        </a>
    </li>
</ul>
