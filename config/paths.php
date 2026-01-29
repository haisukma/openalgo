<?php

return [

    // File JSON Market Mover
    'market_mover_json' => env('MARKET_MOVER_JSON'),

    // File CSV Screener
    'screener_csv' => env('SCREENER_CSV_PATH', 'app/public/stockanalysis_screener.csv'),

    //untuk company overview 
    'company_overview_route' => env('COMPANY_OVERVIEW_ROUTE', 'companyoverview.show'),

];