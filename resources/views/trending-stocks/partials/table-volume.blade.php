@if(!empty($table) && !empty($table['rows']))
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
                    @php $ticker = $row['ticker'] ?? ''; @endphp
                    @if(!empty($ticker) && ($row['hasLink'] ?? false))
                        <a href="{{ route('companyoverview.show', ['symbol' => $ticker]) }}" target="_self">
                            {{ $ticker }}
                        </a>
                    @else
                        {{ $ticker }}
                    @endif
                </td>

                {{-- Company Name --}}
                <td>{{ $row['name'] ?? $row['fullName'] ?? '' }}</td>

                {{-- Price --}}
                <td>{{ $row['price'] ?? $row['closePrice'] ?? '' }}</td>

                {{-- Change Amount --}}
                <td>{{ data_get($row, 'change.amount', '') }}</td>

                {{-- Change Percent --}}
                <td>{{ data_get($row, 'change.percent', '') }}</td>

                {{-- Volume --}}
                <td>{{ $row['volume'] ?? '' }}</td>

                {{-- Average Volume --}}
                <td>{{ $row['avgVolume'] ?? '' }}</td>

                {{-- Market Cap --}}
                <td>{{ $row['marketCap'] ?? '' }}</td>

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
