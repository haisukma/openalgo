@if(!empty($table) && !empty($table['rows']))

@php
    // helper untuk mempersingkat angka besar
    function abbreviateNumber($num, $precision = 2) {
        $num = (float)$num;
        if ($num >= 1000000000000) {
            return round($num / 1000000000000, $precision) . 'T'; // triliun
        } elseif ($num >= 1000000000) {
            return round($num / 1000000000, $precision) . 'B'; // milyar
        } elseif ($num >= 1000000) {
            return round($num / 1000000, $precision) . 'M'; // juta
        } elseif ($num >= 1000) {
            return round($num / 1000, $precision) . 'K'; // ribu
        }
        return $num;
    }
@endphp

<div class="table-responsive">
    <table class="table table-hover align-middle ipo-table" style="width:100%">
        <thead>
            <tr>
                <th>Stocks</th>
                <th>Company</th>
                <th>Price</th>
                <th>Change</th>
                <th>% Change</th>
                <th>Volume</th>
                <th>Average Volume</th>
                <th>Market Cap</th>
                <th>Smart Score</th>
                <th>Sector</th>
                <th>Article</th>
            </tr>
        </thead>
        <tbody>
            @foreach($table['rows'] as $row)
            <tr>
                {{-- Stocks with link --}}
                <td>
                    @php
                        $ticker = $row['ticker'] ?? '';
                    @endphp
                    @if(!empty($ticker) && ($row['hasLink'] ?? false))
                        <a href="{{ route('companyoverview.show', ['symbol' => $ticker]) }}" target="_self">
                            {{ $ticker }}
                        </a>
                    @else
                        {{ $ticker }}
                    @endif
                </td>

                {{-- Company Name --}}
                <td>{{ $row['name'] ?? '' }}</td>

                {{-- Price --}}
                <td>{{ $row['price'] ?? $row['closePrice'] ?? '' }}</td>

                {{-- Change Amount --}}
                <td>
                    @php $changeAmount = data_get($row, 'change.amount'); @endphp
                    {{ is_numeric($changeAmount) ? number_format((float)$changeAmount, 2) : ($changeAmount ?? '') }}
                </td>

                {{-- Change Percent --}}
                <td>
                    @php $changePercent = data_get($row, 'change.percent'); @endphp
                    {{ is_numeric($changePercent) ? number_format((float)$changePercent, 2) . '%' : ($changePercent ?? '') }}
                </td>

                {{-- Volume --}}
                <td>{{ $row['volume'] ?? '' }}</td>

                {{-- Average Volume --}}
                <td>
                    @php $avgVolume = $row['avgVolume'] ?? null; @endphp
                    {{ is_numeric($avgVolume) ? abbreviateNumber($avgVolume) : ($avgVolume ?? '') }}
                </td>

                {{-- Market Cap --}}
                <td>
                    @php $marketCap = $row['marketCap'] ?? null; @endphp
                    {{ is_numeric($marketCap) ? abbreviateNumber($marketCap) : ($marketCap ?? '') }}
                </td>

                {{-- Smart Score --}}
                <td>{{ data_get($row, 'smartScore.value', '') }}</td>

                {{-- Sector --}}
                <td>{{ $row['sector'] ?? '' }}</td>

                {{-- Articles --}}
                <td>
                    @php
                        $articles = $row['articles'] ?? [];
                        if (is_string($articles)) {
                            $articles = json_decode($articles, true) ?? [];
                        }
                    @endphp
                    @if(is_array($articles) && count($articles) > 0)
                        <ul class="list-unstyled mb-0">
                            @foreach($articles as $article)
                                <li>
                                    <a href="{{ $article['link'] ?? '#' }}" target="_blank">
                                        {{ $article['title'] ?? 'Article' }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

@else
<p>No data available.</p>
@endif
