@extends('layouts.app')
@section('page-title')
    {{ __('Dashboard') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item" aria-current="page">{{ __('Dashboard') }}</li>
@endsection
@push('script-page')
    <script>
        var options = {
            chart: {
                type: 'area',
                height: 250,
                toolbar: {
                    show: false
                }
            },
            colors: ['#2ca58d', '#0a2342'],
            dataLabels: {
                enabled: false
            },
            legend: {
                show: true,
                position: 'top'
            },
            markers: {
                size: 1,
                colors: ['#fff', '#fff', '#fff'],
                strokeColors: ['#2ca58d', '#0a2342'],
                strokeWidth: 1,
                shape: 'circle',
                hover: {
                    size: 4
                }
            },
            stroke: {
                width: 2,
                curve: 'smooth'
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    type: 'vertical',
                    inverseColors: false,
                    opacityFrom: 0.5,
                    opacityTo: 0
                }
            },
            grid: {
                show: false
            },
            series: [{
                    name: "{{ __('Total Users') }}",
                    data: {!! json_encode($result['organizationByMonth']['data']) !!}
                },
                {
                    name: "{{ __('Total Payment') }}",
                    data: {!! json_encode($result['paymentByMonth']['data']) !!}
                }
            ],
            xaxis: {
                categories: {!! json_encode($result['organizationByMonth']['label']) !!},
                tooltip: {
                    enabled: false
                },
                labels: {
                    hideOverlappingLabels: true
                },
                axisBorder: {
                    show: false
                },
                axisTicks: {
                    show: false
                }
            }
        };
        var chart = new ApexCharts(document.querySelector('#users_and_payments_overview'), options);
        chart.render();


    </script>
    <script>
    var options = {
        chart: {
            type: 'area'
            , height: 250
            , toolbar: {
                show: false
            }
        }
        , colors: ['#2ca58d', '#0a2342']
        , dataLabels: {
            enabled: false
        }
        , legend: {
            show: true
            , position: 'top'
        }
        , markers: {
            size: 1
            , colors: ['#fff', '#fff', '#fff']
            , strokeColors: ['#2ca58d', '#0a2342']
            , strokeWidth: 1
            , shape: 'circle'
            , hover: {
                size: 4
            }
        }
        , stroke: {
            width: 2
            , curve: 'smooth'
        }
        , fill: {
            type: 'gradient'
            , gradient: {
                shadeIntensity: 1
                , type: 'vertical'
                , inverseColors: false
                , opacityFrom: 0.5
                , opacityTo: 0
            }
        }
        , grid: {
            show: false
        }
        , series: [{
            name: "{{ __('Total Customer') }}"
            , type: 'column'
            , data: {
                !!json_encode($result['incomeByDay']['data']) !!
            }
        , }]
        , xaxis: {
            categories: {
                !!json_encode($result['incomeByDay']['label']) !!
            }
            , tooltip: {
                enabled: false
            }
            , labels: {
                hideOverlappingLabels: true
            }
            , axisBorder: {
                show: false
            }
            , axisTicks: {
                show: false
            }
        }
    };
    var chart = new ApexCharts(document.querySelector('#incomeByDay'), options);
    chart.render();

</script>
@endpush
@section('content')
    <div class="row">
        <div class="col-lg-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar bg-light-secondary">
                                <i class="ti ti-users f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="mb-1">{{ __('Total Users') }}</p>
                            <div class="d-flex align-items-center justify-content-between">
                                <h4 class="mb-0">{{ $result['totalOrganization'] }}</h4>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar bg-light-warning">
                                <i class="ti ti-package f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="mb-1">{{ __('Total Packages') }}</p>
                            <div class="d-flex align-items-center justify-content-between">
                                <h4 class="mb-0">{{ $result['totalSubscription'] }}</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar bg-light-primary">
                                <i class="ti ti-history f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="mb-1">{{ __('Total Transaction') }}</p>
                            <div class="d-flex align-items-center justify-content-between">
                                <h4 class="mb-0">{{ $result['totalTransaction'] }}</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar bg-light-danger">
                                <i class="ti ti-credit-card f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="mb-1">{{ __('Total Income') }}</p>
                            <div class="d-flex align-items-center justify-content-between">
                                <h4 class="mb-0">{{ getSettingsValByName('CURRENCY_SYMBOL') . $result['totalIncome'] }}
                                </h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-12 col-md-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div>
                            <h5 class="mb-1">{{ __('Analysis Report') }}</h5>
                            <p class="text-muted mb-2">{{ __('Users and Payments Overview') }}</p>
                        </div>

                    </div>
                    <div id="users_and_payments_overview"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-12 col-md-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="container" style="margin-bottom: 60px;">
                            <div id="tradingview_e4d15"></div>
                            <script type="text/javascript" src="https://s3.tradingview.com/tv.js"></script>
                            <script type="text/javascript">
                                new TradingView.widget({
                                    "width": "100%"
                                    , "height": 700
                                    , "symbol": "NASDAQ:AAPL"
                                    , "interval": "D"
                                    , "timezone": "Asia/Jakarta"
                                    , "theme": "light"
                                    , "style": "1"
                                    , "locale": "id"
                                    , "toolbar_bg": "#f1f3f6"
                                    , "enable_publishing": false
                                    , "allow_symbol_change": true
                                    , "container_id": "tradingview_e4d15"
                                });
                            </script>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-12 col-md-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Latest News </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @foreach($news as $item)
                        @php
                        $content = $item['content'];
                        $title = $content['title'] ?? '-';
                        $url = $content['clickThroughUrl']['url']
                        ?? $content['canonicalUrl']['url']
                        ?? $content['providerContentUrl']
                        ?? '#';
                        @endphp

                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between">
                                <h4>{{ $title }}</h4>
                                <a href="{{ $url }}" class="mt-2 btn btn-sm btn-primary" target="_blank">
                                    Read More
                                </a>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('style')
<style>
    .tradingview-widget-container,
    #tradingview_e4d15 {
        width: 100% !important;
    }

    .card-body {
        padding: 0;
    }

</style>
@endpush
