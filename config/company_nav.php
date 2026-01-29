<?php

return [
    'items' => [
        ['key' => 'advance-tool-overview',              'label' => 'Overview',           'icon' => 'ti ti-layout-dashboard', 'route' => 'companyoverview.show', 'params' => ['symbol' => ':symbol']],
        ['key' => 'advance-tool-analyst-forecasts',     'label' => 'Analyst Forecasts',  'icon' => 'ti ti-target-arrow', 'route' => 'company.forecast.show', 'params' => ['symbol' => ':symbol']],
        ['key' => 'advance-tool-ai-stock-analysis',     'label' => 'AI Stock Analysis',  'icon' => 'ti ti-robot', 'badge' => ['text' => 'Popular', 'class' => 'bg-secondary'], 'feature' => 'ai_stock', 'route' => 'company.stock_analysis.show', 'params' => ['symbol' => ':symbol']],
        ['key' => 'advance-tool-dividends',             'label' => 'Dividends',          'icon' => 'ti ti-cash', 'route' => 'company.dividends.show', 'params' => ['symbol' => ':symbol']],
        ['key' => 'advance-tool-earnings',              'label' => 'Earnings',           'icon' => 'ti ti-report-money', 'route' => 'company.earnings.show', 'params' => ['symbol' => ':symbol']],
        ['key' => 'advance-tool-ownership',             'label' => 'Ownership',          'icon' => 'ti ti-user-shield', 'route' => 'company.ownership.show', 'params' => ['symbol' => ':symbol']],
        ['key' => 'advance-tool-financials',            'label' => 'Financials',         'icon' => 'ti ti-file-invoice', 'route' => 'company.financials.show', 'params' => ['symbol' => ':symbol']],
        ['key' => 'advance-tool-statistic',             'label' => 'Statistics',         'icon' => 'ti ti-chart-bar', 'badge' => ['text' => 'New', 'class' => 'bg-info text-dark'], 'route' => 'company.statistics.show', 'params' => ['symbol' => ':symbol']],
        ['key' => 'advance-tool-technical-analysis',    'label' => 'Technical Analysis', 'icon' => 'ti ti-graph', 'route' => 'company.technical.show', 'params' => ['symbol' => ':symbol']],
        ['key' => 'advance-tool-historical',            'label' => 'Historical Prices',  'icon' => 'ti ti-history', 'route' => 'company.historical', 'params' => ['symbol' => ':symbol']],
        ['key' => 'advance-tool-news',                  'label' => 'News & Insights',    'icon' => 'ti ti-news', 'route' => 'company.news', 'params' => ['symbol' => ':symbol']],
        ['key' => 'advance-tool-chart',                 'label' => 'Chart',              'icon' => 'ti ti-chart-area', 'route' => 'company.chart.show', 'params' => ['symbol' => ':symbol']],

        // --- SUBMENU ADA DI SINI ---
        [
            'key' => 'advance-tool-optionchart',
            'label' => 'Option Chart',
            'icon' => 'ti ti-report',
            'route' => '',
            'params' => ['symbol' => ':symbol'],
            'children' => [
                [
                    'key' => 'advance-tool-open-interest', //  Open Interest option_openinterest
                    'label' => 'Open Interest',
                    'route' => 'company.openinterest.show',
                    'params' => ['symbol' => ':symbol'],
                ],
                [
                    'key' => 'advance-tool-volume', //  Volume option_volume
                    'label' => 'Volume',
                    'route' => 'company.option.show',
                    'params' => ['symbol' => ':symbol'],
                ],
            ], // ✅ tutup array children
        ], // ✅ tutup item optionchart
    ],

    'features' => [
        'ai_stock' => true,
    ],
];
