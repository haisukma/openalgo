@if(!empty($table['rows']) && count($table['rows']) > 0)

<div class="table-responsive">
    <table class="table table-hover align-middle nowrap ipo-table" style="width:100%">
        <thead>
            <tr>
                <th>Stocks</th>
                <th>Company</th>
                <th>Stock Rating</th>
                <th>Analyst Price Target</th>
                <th>Ratings in Last 72 Hours</th>
                <th>1 Month %</th>
                <th>Market Cap</th>
                <th>Last Rating</th>
                <th>Sector</th>
            </tr>
        </thead>
        <tbody>
            @foreach($table['rows'] as $row)
            <tr>
                {{-- Stocks with link --}}
                <td>
                    @if(!empty($row['ticker']) && ($row['hasLink'] ?? false))
                        <a href="{{ route('companyoverview.show', ['symbol' => $row['ticker']]) }}">
                            {{ $row['ticker'] }}
                        </a>
                    @else
                        {{ $row['ticker'] ?? '' }}
                    @endif
                </td>

                {{-- Company name --}}
                <td>{{ $row['name'] ?? '' }}</td>

                {{-- Stock Rating --}}
                <td>{{ $row['analystRatings']['consensus']['id'] ?? '' }}</td>

                {{-- Analyst Price Target --}}
                <td>
                    @php
                        $priceTarget = $row['analystRatings']['consensus']['priceTarget']['value'] ?? null;
                    @endphp
                    {{ is_numeric($priceTarget) ? number_format((float)$priceTarget, 2) : ($priceTarget ?? '') }}
                </td>

                {{-- Ratings in Last 72 Hours --}}
                <td>{{ $row['analystRatings']['consensus']['total'] ?? '' }}</td>

                {{-- 1 Month % --}}
                <td>
                    @php
                        $gainMonthly = $row['gain']['monthly'] ?? null;
                    @endphp
                    {{ is_numeric($gainMonthly) ? number_format((float)$gainMonthly, 2) . '%' : ($gainMonthly ?? '') }}
                </td>

                {{-- Market Cap --}}
                <td>
                    @php
                        $marketCap = $row['marketCap'] ?? null;
                    @endphp
                    {{ is_numeric($marketCap) ? number_format((float)$marketCap, 0, '.', ',') : ($marketCap ?? '') }}
                </td>

                {{-- Last Rating --}}
                <td>
                    {{ $row['bestAnalystMostAccurate']['expert']['lastRating']['action'] ?? '' }}
                    {{ $row['bestAnalystMostAccurate']['expert']['lastRating']['date'] ?? '' }}
                </td>

                {{-- Sector --}}
                <td>{{ $row['sector'] ?? '' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

@else
<p>No data available.</p>
@endif
