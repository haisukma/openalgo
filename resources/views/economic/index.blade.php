@extends('layouts.app')
@section('page-title')
    <h2>{{ __('Economic Calendar') }}</h2>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Economic Calendar') }}</li>
@endsection

@section('content')
<div class="container" style="padding-top:30px;">
    <!-- <h1>Economic Calendar</h1> -->

    @foreach($data as $key => $table)
        <!-- <h3>{{ ucfirst($key) }}</h3> -->
        <table class="table table-bordered table-striped table-sm ipo-table" id="table-{{ $key }}">
            <thead>
                <tr>
                    <th style="width:10%">Date</th>
                    <th style="width:8%">Time</th>
                    <th style="width:10%">Country</th>
                    <th style="width:8%">Impact</th>
                    <th style="width:25%">Event</th>
                    <th style="width:10%">Actual</th>
                    <th style="width:10%">Forecast</th>
                    <th style="width:10%">Previous</th>
                </tr>
            </thead>
            <tbody>
                @foreach($table['rows'] as $row)
                    @php
                        $timeRaw  = $row['time'] ?? '';
                        $country  = $row['country'] ?? '';
                        $impact   = $row['impact'] ?? '';
                        $event    = $row['event'] ?? '';
                        $actual   = $row['actual'] ?? '';
                        $forecast = $row['forecast'] ?? '';
                        $previous = $row['prev'] ?? '';

                        $displayTime = $timeRaw;
                        $displayDate = '';
                        $orderTime   = $timeRaw;
                        $orderDate   = $timeRaw;

                        if (is_string($timeRaw) && preg_match('/\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?Z/', $timeRaw)) {
                            try {
                                $dt = new DateTime($timeRaw);
                                $displayTime = $dt->format('H:i');
                                $displayDate = $dt->format('Y-m-d');
                                $orderTime   = $dt->format('Y-m-d H:i:s');
                                $orderDate   = $dt->format('Y-m-d');
                            } catch (Exception $e) {}
                        }
                    @endphp
                    <tr>
                        <td data-order="{{ $orderDate }}">{{ $displayDate }}</td>
                        <td data-order="{{ $orderTime }}">{{ $displayTime }}</td>
                        <td>{{ $country }}</td>
                        <td>{{ $impact }}</td>
                        <td style="text-align:left;">{{ $event }}</td>
                        <td>{{ $actual }}</td>
                        <td>{{ $forecast }}</td>
                        <td>{{ $previous }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach
</div>
@endsection
@section('scripts')
<!-- CSS DataTables -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.6.1/css/responsive.dataTables.min.css">



<style>
table.ipo-table th, table.ipo-table td {
  text-align: center;
  vertical-align: middle;
  white-space: nowrap;
}
table.ipo-table th:nth-child(5),
table.ipo-table td:nth-child(5) {
  text-align:left;
}
</style>


<!-- JS jQuery + DataTables -->
<script src="https://cdn.datatables.net/responsive/2.6.1/js/dataTables.responsive.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

<script>
$(document).ready(function() {
    $('.ipo-table').each(function() {
        $(this).DataTable({
            responsive: true,
            scrollX: true,
            pageLength: 25,
            order: [[0, 'asc'], [1, 'asc']] // sort default: Date asc, Time asc
        });
    });
});
</script>
@endsection
