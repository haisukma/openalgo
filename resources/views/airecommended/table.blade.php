@extends('layouts.app')

@section('page-title')
    {{ __('Top Smart Score Stocks') }}
@endsection

@section('content')
<div class="container-fluid">
    <h2 class="mb-4">Top Smart Score Stocks</h2>

    @if (!empty($records) && is_array($records))
        <div class="table-responsive">
            <table id="stocksTable" class="table table-striped table-bordered dt-responsive nowrap w-100">
                <thead class="table-light">
                    <tr>
                        <th></th>
                        <th>Symbol</th>
                        <th>Company Name</th>
                        <th>Sector</th>
                        <th>Analyst Consensus</th>
                        <th>Best Analyst Consensus</th>
                        <th>Reported EPS</th>
                        <th>Total Revenue</th>
                        <th>Next Earnings Date</th>
                        <th>Report Link</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($records as $row)
                        @php
                            $eps = $row['lastReportedEps'] ?? [];
                            $next = $row['nextEarningsReport'] ?? [];
                            $consensus = strtolower($row['analystConsensus']['consensus'] ?? 'na');
                            $badgeClass = match($consensus) {
                                'strongbuy' => 'badge bg-success',
                                'buy' => 'badge bg-primary',
                                'hold' => 'badge bg-warning text-dark',
                                'sell' => 'badge bg-danger',
                                default => 'badge bg-secondary',
                            };
                        @endphp
                        <tr>
                            <td class="details-control"></td>
                            <td>{{ $row['ticker'] ?? '-' }}</td>
                            <td>{{ $eps['company'] ?? '-' }}</td>
                            <td>{{ $row['sectorId'] ?? '-' }}</td>
                            <td><span class="{{ $badgeClass }}">{{ $row['analystConsensus']['consensus'] ?? '-' }}</span></td>
                            <td>{{ $row['bestAnalystConsensus']['consensus'] ?? '-' }}</td>
                            <td>{{ $eps['reportedEPS'] ?? '-' }}</td>
                            <td>{{ isset($eps['totalRevenue']) ? number_format($eps['totalRevenue'], 0) : '-' }}</td>
                            <td>{{ isset($next['date']) ? \Carbon\Carbon::parse($next['date'])->format('d M Y') : '-' }}</td>
                            <td>
                                @if (!empty($eps['urlReport']))
                                    <a href="{{ $eps['urlReport'] }}" target="_blank" rel="noopener noreferrer">📄 View</a>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="alert alert-warning">
            🚫 Tidak ada data yang dapat ditampilkan. Pastikan file <code>top_smart_score_stocks.csv</code> memiliki isi dan format <code>data</code> yang valid.
        </div>
    @endif
</div>
@endsection

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
    <style>
        .badge {
            font-size: 0.85rem;
            padding: 0.4em 0.6em;
            border-radius: 0.5rem;
        }

        td.details-control {
            cursor: pointer;
        }

        td.details-control::before {
            content: "+";
            font-weight: bold;
            margin-right: 5px;
        }

        tr.shown td.details-control::before {
            content: "−";
        }
    </style>
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>

    <script>
        function format(rowData) {
            return `
                <div class="px-3 py-2">
                    <strong>Detail tambahan:</strong>
                    <ul class="mb-0">
                        <li><strong>Symbol:</strong> ${rowData[1]}</li>
                        <li><strong>Company:</strong> ${rowData[2]}</li>
                        <li><strong>Sector:</strong> ${rowData[3]}</li>
                        <li><strong>Reported EPS:</strong> ${rowData[6]}</li>
                        <li><strong>Total Revenue:</strong> ${rowData[7]}</li>
                        <li><strong>Next Earnings Date:</strong> ${rowData[8]}</li>
                    </ul>
                </div>
            `;
        }

        $(document).ready(function () {
            const table = $('#stocksTable').DataTable({
                responsive: false,
                pageLength: 10,
                order: [[1, 'asc']],
                dom: '<"row mb-3"<"col-md-6"l><"col-md-6 text-end"f>>' +
                     '<"row"<"col-12"tr>>' +
                     '<"row mt-3"<"col-md-5"i><"col-md-7 text-end"p>>',
                language: {
                    searchPlaceholder: '🔍 Cari simbol...',
                    search: '',
                    lengthMenu: 'Tampilkan _MENU_',
                    info: 'Menampilkan _START_ sampai _END_ dari total _TOTAL_ entri',
                    paginate: {
                        previous: '&laquo;',
                        next: '&raquo;'
                    }
                },
                columnDefs: [
    { orderable: false, className: 'details-control', targets: 0 },
    { responsivePriority: 1, targets: 1 }, // Symbol
    { responsivePriority: 2, targets: 2 }, // Company
    { responsivePriority: 3, targets: 3 }, // Sector
    { responsivePriority: 4, targets: 4 }, // Analyst Consensus
    { responsivePriority: 5, targets: 5 }, // Best Analyst
    { responsivePriority: 6, targets: 6 }, // Reported EPS
    { responsivePriority: 7, targets: 7 }, // Total Revenue
    { responsivePriority: 8, targets: 8 }, // Next Earnings Date
    { responsivePriority: 9, targets: 9 }, // Report Link
]
            });

            $('#stocksTable tbody').on('click', 'td.details-control', function () {
                const tr = $(this).closest('tr');
                const row = table.row(tr);

                if (row.child.isShown()) {
                    row.child.hide();
                    tr.removeClass('shown');
                } else {
                    row.child(format(row.data())).show();
                    tr.addClass('shown');
                }
            });
        });
    </script>
@endpush
