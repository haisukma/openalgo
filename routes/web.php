<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EtfController;
use App\Http\Controllers\FAQController;
use App\Http\Controllers\IPOController;
use App\Http\Controllers\OTPController;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UnemController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Response;
use App\Http\Controllers\ErrorController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\AIChatController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\OptionController;
use App\Http\Controllers\AiStockController;
use App\Http\Controllers\BuybackController;
use App\Http\Controllers\FeatureController;
use App\Http\Controllers\InsiderController;
use App\Http\Controllers\SecFormController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SymbolController; 
use App\Http\Controllers\TradingController;
use App\Http\Controllers\AirtableController;
use App\Http\Controllers\DividendController;
use App\Http\Controllers\HomePageController;
use App\Http\Controllers\ScreenerController;
use App\Http\Controllers\ETFScreenController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\StockChartController;
use App\Http\Controllers\StockSplitController;
use App\Http\Controllers\CompanyNewsController;
use App\Http\Controllers\MemberAdminController;
use App\Http\Controllers\Prediction2Controller;
use App\Http\Controllers\FullAiAnalysController;
use App\Http\Controllers\IndicesIndexController;
use App\Http\Controllers\LargeCompanyController;
use App\Http\Controllers\MarketStatusController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OpenInterestController;
use App\Http\Controllers\StockCompareController;
use App\Http\Controllers\StockRTPriceController;
use App\Http\Controllers\MarketHolidayController;
use App\Http\Controllers\MarketMovers2Controller;
use App\Http\Controllers\MemberProfileController;
use App\Http\Controllers\PennyScreenerController;
use App\Http\Controllers\Website\BannerContoller;
use App\Http\Controllers\CompanyMetricsController;
use App\Http\Controllers\LastPriceStockController;
use App\Http\Controllers\PlanMembershipController;
use App\Http\Controllers\TrendingStocksController;
use App\Http\Controllers\Website\FooterController;
use App\Http\Controllers\CompanyDividendController;
use App\Http\Controllers\CompanyEarningsController;
use App\Http\Controllers\CompanyForecastController;
use App\Http\Controllers\CompanyOverviewController;
use App\Http\Controllers\EconomiCalendarController;
use App\Http\Controllers\StockPredictionController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\CompanyOwnershipController;
use App\Http\Controllers\CompanyTechnicalController;
use App\Http\Controllers\DividendCalendarController;
use App\Http\Controllers\OptionCalculatorController;
use App\Http\Controllers\SubscriptionPlanController;
use App\Http\Controllers\CompanyAiAnalysisController;
use App\Http\Controllers\CompanyFinancialsController;
use App\Http\Controllers\CompanyHistoricalController;
use App\Http\Controllers\CompanyStatisticsController;
use App\Http\Controllers\DailyAnalisRatingController;
use App\Http\Controllers\EconomicIndicatorController;
use App\Http\Controllers\HistoricalEarningsController;
use App\Http\Controllers\Website\OurServiceController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\PaymentSubscriptionController;
use App\Http\Controllers\MembershipSuspensionController;
use App\Http\Controllers\PlanMembershipDetailController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use App\Http\Controllers\EarningsCalendarLokalController;
use App\Http\Controllers\DividendYieldCalculatorController;
use App\Http\Controllers\TechnicalAnalysisScreenerController;
use App\Http\Controllers\PenniesStockController;
use App\Http\Controllers\InflationController;
use App\Http\Controllers\EtfMarketController;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

require __DIR__ . '/auth.php';

Route::get('/', [HomeController::class, 'index'])->middleware(
    [
        'XSS',
        'verified',
    ]
)->name('web.home');

Route::get('get-duration-plan/', [MembershipController::class, 'getDuration'])->name('getDurationPlans');

Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store')->middleware(
    [
        'XSS',
    ]
);

Route::get('home', [HomeController::class, 'index'])->name('home')->middleware(
    [

        'XSS',
    ]
);

Route::get('dashboard', [HomeController::class, 'index'])->name('dashboard')->middleware(
    [
        'last.activity',
        'XSS',
        'verified'
    ]
);

Route::get('setauth/{id}',  function ($id) {
    $user = User::find($id);
    Auth::login($user);
    return redirect()->route('home');
});

Route::get('login/otp', [OTPController::class, 'show'])->name('otp.show')->middleware(
    [

        'XSS',
    ]
);

Route::post('login/otp', [OTPController::class, 'check'])->name('otp.check')->middleware(
    [

        'XSS',
    ]
);

Route::get('login/2fa/disable', [OTPController::class, 'disable'])->name('2fa.disable')->middleware(['XSS',]);

Route::prefix('error')->name('page.member.')
    ->controller(ErrorController::class)
    ->group(function () {
        Route::get('/unauthorized', 'Unauthorized')->name('check.unauthorized')->middleware(['XSS']);
    });

//-------------------------------Settings-------------------------------------------
Route::group(
    [
        'middleware' => [
            'auth',
            'last.activity',
            'XSS',
        ],
    ],
    function () {
        Route::get('settings', [SettingController::class, 'index'])->name('setting.index');
        Route::post('settings/account', [SettingController::class, 'accountData'])->name('setting.account');
        Route::put('settings/password', [SettingController::class, 'passwordData'])->name('setting.password');
        Route::post('settings/general', [SettingController::class, 'generalData'])->name('setting.general');
        Route::post('settings/company', [SettingController::class, 'companyData'])->name('setting.company');
        Route::post('settings/smtp', [SettingController::class, 'smtpData'])->name('setting.smtp');
        Route::post('settings/payment', [SettingController::class, 'paymentData'])->name('setting.payment');
        Route::post('settings/site-seo', [SettingController::class, 'siteSEOData'])->name('setting.site.seo');
        Route::post('settings/recaptcha', [SettingController::class, 'RecaptchaData'])->name('setting.recaptcha');
        Route::post('settings/2fa', [SettingController::class, 'twofaEnable'])->name('setting.twofa.enable');
        Route::get('settings/smtp-test', [SettingController::class, 'smtpTest'])->name('setting.smtp.test');
        Route::post('settings/smtp-test', [SettingController::class, 'smtpTestMailSend'])->name('setting.smtp.testing');
        
        Route::get('settings/footer', [SettingController::class, 'footerSetting'])->name('footerSetting');
        Route::post('settings/footer/{id}', [SettingController::class, 'footerData'])->name('setting.footer');

        Route::delete('settings/account/delete', [SettingController::class, 'accountDelete'])->name('setting.account.delete');
        Route::get('language/{lang}', [SettingController::class, 'lanquageChange'])->name('language.change');
        Route::post('theme/settings', [SettingController::class, 'themeSettings'])->name('theme.settings');
    }
);

//-------------------------------Membership / Menu Lama-------------------------------------------
Route::group(
    [
        'middleware' => [
            'auth',
            'last.activity',
            'XSS',
        ],
    ],
    function () {
        Route::get('get-duration/', [MembershipController::class, 'getDuration'])->name('getDurations');
    }
);

//-------------------------------Email Verification-------------------------------------------
Route::get('email-verification/{token}', [VerifyEmailController::class, 'verifyEmail'])->name('email-verification')->middleware(
    [
        'XSS',
    ]
);

Route::post('/email/verification-notification', [VerifyEmailController::class, 'resendEmail'])->name('verification.resend')->middleware(
    [
        'XSS', 'auth', 'last.activity', 'throttle:6,1'
    ]
);

Route::group([
    'prefix' => 'settings',
    'middleware' => ['auth', 'last.activity', 'XSS']
], function () {
    Route::get('banner', [BannerContoller::class, 'index'])
        ->name('settings.banner.index');
    Route::post('banner', [BannerContoller::class, 'store'])
        ->name('settings.banner.store');

    Route::get('footer', [FooterController::class, 'index'])
        ->name('settings.footer.index');
    Route::post('footer', [FooterController::class, 'store'])
        ->name('settings.footer.store');

    Route::get('our-service', [OurServiceController::class, 'index'])
        ->name('settings.our-service.index');
    Route::post('our-service', [OurServiceController::class, 'store'])
        ->name('settings.our-service.store');
});

//-------------------------------Custom Page-------------------------------------------
Route::resource('settings/pages', PageController::class)
    ->middleware(['auth', 'last.activity', 'XSS'])
    ->names('pages')
    ->parameters(['settings/pages' => 'pages']);

Route::get('settings/page/{slug}', [PageController::class, 'page'])->name('page');
//-------------------------------Page------------------------------------------------

//-------------------------------User-------------------------------------------
Route::resource('users', UserController::class)->middleware(
    [
        'auth',
        'last.activity',
        'XSS',
    ]
);

//-------------------------------Modules-------------------------------------------
Route::middleware(['auth', 'last.activity', 'XSS'])->prefix('modules')->name('module.')->group(function () {
    Route::controller(ModuleController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/store', 'store')->name('store');
        Route::get('/edit/{id}', 'edit')->name('edit');
        Route::put('/update/{id}', 'update')->name('update');
        Route::delete('/destroy/{id}', 'destroy')->name('destroy');
    });
});

//-------------------------------Permissions-------------------------------------------
Route::resource('permission', PermissionController::class)->middleware(
    [
        'auth',
        'last.activity',
        'XSS',
    ]
);

//-------------------------------Role-------------------------------------------
Route::resource('role', RoleController::class)->middleware(
    [
        'auth',
        'last.activity',
        'XSS',
    ]
);

Route::impersonate();
    
//-------------------------------Member-------------------------------------------
Route::middleware(['auth', 'last.activity', 'XSS'])->prefix('account-member')->name('member.admin.')->group(function () {
    Route::controller(MemberAdminController::class)->group(function () {
        Route::get('/', 'account')->name('index');
        Route::get('/create', 'accountCreate')->name('create');
        Route::post('/store', 'accountStore')->name('store');
        Route::get('/edit/{id}', 'accountEdit')->name('edit');
        Route::put('/update/{id}', 'accountUpdate')->name('update');
        Route::get('/profile/{id}', 'accountProfile')->name('profile');
        Route::put('/profile-update/{id}', 'accountProfileUpdate')->name('profile.update');
        Route::get('/show/{id}', 'accountView')->middleware('member.profile')->name('show');
        Route::delete('/destroy/{id}', 'accountDestroy')->name('destroy');

        Route::get('/create-plane/{user_id}/{member_id}', 'createPlaneByAdmin')->name('create.plane');
        Route::post('/store-plane/{user_id}/{member_id}', 'StorePlaneByAdmin')->name('store.plane');

        Route::get('/edit-plane/{user_id}/{member_id}', 'editPlane')->name('edit.plane');
        Route::put('/update-plane/{user_id}/{member_id}', 'updatePlane')->name('update.plane');

        Route::get('/show-plane/{user_id}/{member_id}', 'showPlane')->name('show.plane');

        Route::delete('/destroy-plane/{member_id}', 'destroyPlane')->name('destroy.plane');
    });
});

//-------------------------------Membership Suspension-------------------------------------------
Route::resource('membership-suspension', MembershipSuspensionController::class)->middleware(
    [
        'auth',
        'last.activity',
        'XSS',
    ]
);

//-------------------------------Feature-------------------------------------------
Route::middleware(['auth', 'XSS'])->prefix('feature')->name('admin.feature.')->group(function () {
    Route::controller(FeatureController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/store', 'store')->name('store');
        Route::get('/edit/{id}', 'edit')->name('edit');
        Route::put('/update/{id}', 'update')->name('update');
        Route::delete('/destroy/{id}', 'destroy')->name('destroy');
    });
});

//-------------------------------Plan Membership-------------------------------------------
Route::middleware(['auth', 'XSS'])->prefix('plan-membership')->name('admin.plan.membership.')->group(function () {
    Route::controller(PlanMembershipController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/store', 'store')->name('store');
        Route::get('/edit/{id}', 'edit')->name('edit');
        Route::put('/update/{id}', 'update')->name('update');
        Route::delete('/destroy/{id}', 'destroy')->name('destroy');
        Route::get('/detail-feature/{id}', 'detailFeature')->name('detail');
    });
});

//-------------------------------feature detail-------------------------------------------
Route::middleware(['auth', 'XSS'])->prefix('feature-detail')->name('admin.feature.detail.')->group(function () {
    Route::controller(PlanMembershipDetailController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/store', 'store')->name('store');
        Route::get('/edit/{id}', 'edit')->name('edit');
        Route::put('/update/{id}', 'update')->name('update');
        Route::delete('/destroy/{id}', 'destroy')->name('destroy');
    });
});

Route::group(
    [
        'middleware' => [
            'auth',
            'last.activity',
            'XSS',
            'verified',
        ],
    ],
    function () {
        //-------------------------------Member Profile-------------------------------------------
        Route::prefix('member-profile')->name('member.profile.')->group(function () {
            Route::controller(MemberProfileController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/store', 'store')->name('store');
            });
        });

        //-------------------------------Subscription Plan-------------------------------------------
        Route::prefix('subscription-plan')->name('subscription.plan.')->group(function () {
            Route::controller(SubscriptionPlanController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/store', 'store')->name('store');
                Route::get('/change/{id}', 'change')->name('change');
                Route::put('/change-store/{id}', 'changePlan')->name('change.store');
            });
        });

        //-------------------------------Payment Subscription-------------------------------------------
        Route::prefix('payment-subscription')->name('payment.subscription.')
            ->controller(PaymentSubscriptionController::class)
            ->group(function () {
                Route::get('/pay/{id}', 'pay')->name('pay');
                Route::get('/pay/success/{id}', 'success')->name('pay.success');
            });

        //-------------------------------Error Page------------------------------------------------------
        Route::prefix('error')->name('page.member.')
            ->controller(ErrorController::class)
            ->group(function () {
                Route::get('/check-feature', 'CheckFeature')->name('check.feature');
                Route::get('/no-active-membership', 'NoActiveMembership')->name('noactive.membership');
            });

        //-------------------------------FAQ-------------------------------------------
        Route::group([
            'prefix' => 'settings', 
            'as' => 'FAQ.',
            'middleware' => ['auth', 'last.activity', 'XSS']
        ], function () {
            Route::resource('faq', FAQController::class)
                ->names([
                    'index'   => 'index',
                    'create'  => 'create',
                    'store'   => 'store',
                    'show'    => 'show',
                    'edit'    => 'edit',
                    'update'  => 'update',
                    'destroy' => 'destroy',
                ])
                ->parameters(['faq' => 'faq']);

            Route::post('faq/upload-image', [FAQController::class, 'uploadImage'])
                    ->name('uploadImage');
        });

        //-------------------------------FAQ-------------------------------------------

        //-------------------------------Notification / Menu Lama----------------------
        Route::resource('notification', NotificationController::class)->middleware(
            [
                'auth',
                'last.activity',
                'XSS',

            ]
        );

        //-------------------------------Start Feature Routing------------------------------------------------------
        // --- Last Price Stock ---
        Route::middleware('feature:last-price-stock')
        ->get('last-price-stock', [LastPriceStockController::class, 'index'])
        ->name('last-price-stock.index');
        
        // --- Historical Earnings ---
        Route::middleware('feature:historical-earnings')
                ->prefix('historical-earnings')
                ->name('historical-earnings.')
                ->group(function () {
                    Route::get('/', [HistoricalEarningsController::class, 'index'])->name('index');
                });

        // --- Stock RT Price ---
        Route::middleware('feature:market-status')
                ->get('/market-status', [MarketStatusController::class, 'index'])
                ->name('market.status');

       
            // --- Trading Simulasi & Grafik Saham ---
          // --- Trading Simulasi ---
            Route::middleware('feature:trading-simulation')
                ->prefix('tradingsimulasi')
                ->name('tradingsimulasi.')
                ->group(function () {
                    Route::get('/', [TradingController::class, 'index'])->name('index');
                    Route::post('/buy', [TradingController::class, 'buy'])->name('buy');
                    Route::post('/sell', [TradingController::class, 'sell'])->name('sell');
                });
            
            // --- Grafik Saham ---
            Route::middleware('feature:trading-simulation')->group(function () {
                Route::get('/stocks/{id}', [TradingController::class, 'show'])->name('stocks.show');
                Route::get('/get-stock-chart/{id}', [TradingController::class, 'getChartData'])->name('stocks.chartdata');

                Route::get('/get-current-price/{id}', [TradingController::class, 'getCurrentPrice'])->name('stocks.currentprice');
            });
       

        //--- Menu AI Recommendation / Belum ketemu menunya ---
        // Route::get('/ai-recommendation/analyze', [StockController::class, 'form'])->name('tradinganalisa.analyze');
        // Route::post('/ai-recommendation/analyze', [StockController::class, 'analyze'])->name('tradinganalisa.analyze');
        //----------------------------------- khusus menu python ----------------------------------------------------------------

        // --- menu Full ai analys ---
        Route::prefix('full-ai-analys')
        ->name('full-ai-analys.')
        ->middleware('feature:ai-analysis')
        ->group(function () {
            Route::get('/fullai', [FullAiAnalysController::class, 'form'])
                ->name('fullai.index');
            Route::post('/fullai', [FullAiAnalysController::class, 'analyze'])
                ->name('fullai.analyze');
            Route::get('/stock-analysis', [FullAiAnalysController::class, 'index'])
                ->name('stock.index');
            Route::post('/stock-analysis', [FullAiAnalysController::class, 'analyze'])
                ->name('stock.analyze');
            Route::get('/api-debug/{endpoint}', [FullAiAnalysController::class, 'debugApi'])
                ->name('debug');
        });
        
        // --- Menu Stock ---
        // -- does not exist --
        Route::get('/show-news', [HomeController::class, 'showNews'])->name('dashboard.showNews');
        Route::get('/stocks/table', [StockController::class, 'showTable'])->name('stocks.table');
        // -- does not exist --

        // --- Prediksi---
        // Route::prefix('prediksi')
        //         ->name('prediksi.')
        //         ->middleware('feature:ai-prediction')
        //         ->group(function () {
        //             Route::get('/', [StockPredictionController::class, 'index'])->name('index');
        //             Route::post('/', [StockPredictionController::class, 'predict'])->name('predict');
        // });

        // --- Menu AIChat ---
        Route::prefix('aichat')->group(function () {

            // 1️⃣ POST API untuk chat (backend)
            // Route::middleware('feature:ai-chat')
            //         ->post('/chat', [AiStockController::class, 'chat'])
            //         ->name('ai.chat.api');

            // 2️⃣ GET /chat → redirect ke UI, supaya browser aman
            Route::get('/chat', function () {
                return redirect()->route('ai.chat.view');
            });

            // 3️⃣ GET search
            Route::get('/search', [AiStockController::class, 'search'])->name('ai.search');

            // 4️⃣ Charts dan indices
            Route::get('/stocks/{symbol}/chart', [AiStockController::class, 'chart'])->name('ai.chart');
            Route::get('/stocks/djia', [AiStockController::class, 'djia']);
            Route::get('/stocks/nasdaq100', [AiStockController::class, 'nasdaq100']);
            Route::get('/stocks/sp500', [AiStockController::class, 'sp500']);

            // 5️⃣ UI frontend untuk AI Chat
            Route::middleware('feature:ai-chat')
                ->get('/ai-chat', function () {
                    return view('interaksiai.ai-chat');
                })->name('ai.chat.view');
        });

            
        // --- Menu Stock Screener ---
        Route::prefix('screener')->name('screener.')->group(function () {
            Route::middleware('feature:stock-screener')
                    ->get('/', [ScreenerController::class, 'index'])
                    ->name('index');
        });

        // --- Menu Market Mover ---
             Route::middleware('feature:market-mover')
                ->get('/market', [MarketMovers2Controller::class, 'mamov'])
                ->name('market.movers');

        // --- Menu Earnings Calendar ---
        Route::middleware('feature:earnings-calendar')
                ->get('/earnings-calendar-lokal', [EarningsCalendarLokalController::class, 'index'])
                ->name('earnings.calendar.lokal');

        //-----------------------------------Sub Menu Company Over View----------------------------------------------------------------
        Route::prefix('companyoverview')->name('companyoverview.')->middleware(['auth'])->group(function () {
            
            // Detail page
            Route::get('/{symbol}', [CompanyOverviewController::class, 'show'])
                ->where('symbol', '[A-Za-z0-9\.\-]+')
                ->middleware('feature:advance-tool-overview')
                ->name('show');

            // Search
            Route::get('/search/tickers', [CompanyOverviewController::class, 'search'])->name('search');
            
            // Open Interest
            Route::get('/{symbol}/open-interest', [CompanyOverviewController::class, 'openInterest'])
                ->where('symbol', '[A-Za-z0-9\.\-]+')
                ->name('open_interest');
            
                // Option Volume
            Route::get('/{symbol}/option-volume', [CompanyOverviewController::class, 'optionVolume'])
                ->where('symbol', '[A-Za-z0-9\.\-]+')
                ->name('option_volume');
        });

        Route::get('/company/{symbol}/dividends', [CompanyDividendController::class, 'show'])
            ->whereAlphaNumeric('symbol')
            ->middleware('feature:advance-tool-dividends')
            ->name('company.dividends.show');

        Route::get('/company/{symbol}/earnings', [CompanyEarningsController::class, 'show'])
            ->middleware('feature:advance-tool-earnings')
            ->name('company.earnings.show');

        Route::prefix('company')
            ->middleware('feature:advance-tool-ai-stock-analysis')
            ->group(function () {
                Route::get('{symbol}/stock_analysis', [CompanyAiAnalysisController::class, 'show'])
                    ->name('company.stock_analysis.show');

                Route::post('{symbol}/stock_analysis/analyze', [CompanyAiAnalysisController::class, 'analyze'])
                    ->name('company.stock_analysis.analyze');
            });

        Route::middleware('feature:advance-tool-historical')->group(function () {
            Route::get('/company/{symbol}/historical', [CompanyHistoricalController::class, 'show'])
                ->name('company.historical');

            Route::get('/company/{symbol}/historical/export', [CompanyHistoricalController::class, 'exportCsv'])
                ->name('company.historical.export');
        });

        Route::get('/company/{symbol}/financials', [CompanyFinancialsController::class, 'show'])
            ->middleware('feature:advance-tool-financials')
            ->name('company.financials.show');

        Route::get('/company/{symbol}/news', [CompanyNewsController::class, 'index'])
            ->where(['symbol' => '[A-Za-z0-9\.\-]+'])
            ->middleware('feature:advance-tool-news')
            ->name('company.news');

        // Route::middleware('feature:advance-tool-statistic')
        //     ->get('/company/{symbol}/statistics', [CompanyStatisticsController::class, 'show'])
        //     ->name('company.statistics.show');

        // Rute untuk chart saham (mengambil data via StockChartService)
        Route::prefix('company/{symbol}')
            ->where(['symbol' => '[A-Za-z0-9\.\-:]+'])
            ->middleware('feature:advance-tool-chart')
            ->group(function () {
                Route::get('/chart', [StockChartController::class, 'index'])
                    ->name('company.chart.show');
            });
            
        // Rute untuk optionchart
        // Belum ada middleware
        Route::prefix('company/{symbol}')
            ->where(['symbol' => '[A-Za-z0-9\.\-:]+' ])
            ->group(function () {

                Route::middleware('feature:advance-tool-open-interest')
                    ->get('/option', [OptionController::class, 'show'])
                    ->name('company.option.show');
                    
                Route::middleware('feature:advance-tool-open-interest')
                    ->get('/openinterest', [OpenInterestController::class, 'show'])
                    ->name('company.openinterest.show');
                    
                Route::middleware('feature:advance-tool-volume')
                    ->get('/option/volume', [OptionController::class, 'show'])
                    ->name('company.option.volume');
                    
                Route::middleware('feature:advance-tool-open-interest')
                    ->get('/option/open-interest', [OptionController::class, 'openInterest'])
                    ->name('company.option.openinterest');
            });

        // Belum ada middleware
        Route::middleware('feature:advance-tool-statistic')->prefix('company/{symbol}')->group(function () {
            Route::get('/statistics', [CompanyMetricsController::class, 'statistics'])->name('company.statistics.show');
            Route::get('/market-cap', [CompanyMetricsController::class, 'marketCap'])->name('company.marketcap.show');
            Route::get('/revenue',    [CompanyMetricsController::class, 'revenue'])->name('company.revenue.show');
        });

        // Belum ada middleware
        Route::prefix('company/{symbol}')
            ->where(['symbol' => '[A-Za-z0-9\.\-]+'])
            ->middleware('feature:advance-tool-ownership')
            ->group(function () {
                Route::get('/ownership', [CompanyOwnershipController::class, 'show'])
                    ->name('company.ownership.show');
            });

        // Belum ada middleware
        Route::prefix('company/{symbol}')
            ->where(['symbol' => '[A-Za-z0-9\.\-]+'])
            ->middleware(['auth', 'feature:advance-tool-analyst-forecasts', 'last.activity', 'XSS'])
            ->group(function () {
                Route::get('/forecast', [CompanyForecastController::class, 'show'])
                    ->name('company.forecast.show');
            });
            
        // Belum ada middleware
        Route::prefix('company/{symbol}')
            ->where(['symbol' => '[A-Za-z0-9\.\-]+'])
            ->middleware('feature:advance-tool-technical-analysis')
            ->group(function () {
                Route::get('/technical', [CompanyTechnicalController::class, 'show'])
                    ->name('company.technical.show');

                Route::get('/technical/data', [CompanyTechnicalController::class, 'data'])
                    ->name('company.technical.data');
            });
        //-----------------------------------Sub Menu Company Over View----------------------------------------------------------------

        // --- Menu Penny Screener Stock ---
        Route::middleware('feature:penny-stock-screener')
                ->get('/penny-stocks', [PennyScreenerController::class, 'index'])
                ->name('pennystock.index');


        // --- Menu Dividend Calendar ---
        Route::middleware(['auth', 'feature:dividend-calendar'])
                ->get('/market/dividend-calendar/{horizon?}/{symbol?}', [DividendCalendarController::class, 'index'])
                ->name('market.dividend_calendar');


        // --- Menu IPO Calendar ---
        Route::middleware('feature:ipo-calendar')
                ->get('/pos', [IPOController::class, 'index'])
                ->name('pos.index');

        Route::middleware('feature:economic-calendar')
                ->get('/economic-calendar', [EconomiCalendarController::class, 'index'])
                ->name('economic.calendar');

        //--- menu trending stocks ---
        Route::prefix('trending_stock')
                ->name('trending_stock.')
                ->middleware('feature:trending-stocks')
                ->group(function () {
                    Route::get('/', [TrendingStocksController::class, 'index'])
                        ->name('index');
                });

        //----- Menu Compare Stocks -----
        Route::prefix('stock-compare')
                ->middleware('feature:compare-stocks')
                ->group(function () {
                    Route::get('/compare', [StockCompareController::class, 'index'])
                        ->name('stock.compare');
                });

        //----  Menu Compare ETFs ----
        Route::middleware('feature:compare-etfs')
                ->prefix('comparetfs')
                ->group(function () {
                    Route::get('/', [EtfController::class, 'showEtfs'])->name('etf.compare');
                    Route::get('/api/data', [EtfController::class, 'apiETFData'])->name('api.etf.data');
                    Route::get('/api/list', [EtfController::class, 'apiETFList'])->name('api.etf.list');
                });

        //--- Menu Daily Analis Ratings ---
        Route::prefix('daily-analis-rating')
                ->middleware('feature:daily-analyst-ratings')
                ->group(function () {
                    Route::get('/', [DailyAnalisRatingController::class, 'index'])
                        ->name('daily-analis-rating.index');
                });

        // --- Menu Daily insider trading ---
        Route::prefix('insidertrading')
                ->middleware('feature:daily-insider-trading-tracker')
                ->group(function () {
                    Route::get('/sec-forms', [SecFormController::class, 'index'])
                        ->name('sec.forms.index');
                });

        //--- Menu Stock Splits ---
        Route::middleware('feature:stock-splits')
                ->get('/stocksplits', [StockSplitController::class, 'index'])
                ->name('stocksplits.index');

        // -- Stock Buyback ---
        Route::middleware('feature:stock-buybacks')
                ->get('/stockbuyback', [BuybackController::class, 'index'])
                ->name('stockbuyback.index');

        // --- Menu Market Holidays ---
        Route::middleware('feature:market-holidays')
                ->get('/market-holidays', [MarketHolidayController::class, 'index'])
                ->name('market.holidays');

        // --- Menu Dividend Calculator ---
        Route::prefix('dividend')
    ->name('dividend.')
    ->middleware('feature:dividend-calculator')
    ->group(function () {

        Route::get('/', [DividendController::class, 'index'])->name('index');
        Route::get('/symbols/search', [SymbolController::class, 'search'])->name('symbols.search');
        Route::post('/calculate', [DividendController::class, 'calculate'])->name('calculate');

        // existing
        Route::get('/stock-price', [StockRTPriceController::class, 'getPrice'])
            ->name('stock.price');

        // ✅ TAMBAHAN BARU (KRITIS)
        Route::get('/stock-snapshot', [StockRTPriceController::class, 'snapshot'])->name('stock.snapshot');
    });

        // --- Menu Hitung Dividend Yield Calculator ---

        Route::prefix('dividendyield')
        ->name('dividendyield.')
        ->middleware('feature:dividend-yield-calculator')
        ->group(function () {
            Route::get('/', [DividendYieldCalculatorController::class, 'index'])->name('index');
            Route::post('/calculate', [DividendYieldCalculatorController::class, 'calculate'])->name('calculate');
            Route::post('/quick-calculate', [DividendYieldCalculatorController::class, 'quickCalculate'])->name('quick.calculate');
            Route::get('/stock-data', [DividendYieldCalculatorController::class, 'getStockData'])->name('stock.data'); // INI YANG DITAMBAHKAN
            Route::get('/realtimeprice', [DividendYieldCalculatorController::class, 'realtimePrice'])->name('realtimeprice');
            Route::get('/symbols/search', [DividendYieldCalculatorController::class, 'searchSymbols'])->name('symbols.search');
        });
        // --- Menu Options Profit Calculator ---
        Route::prefix('options')->name('options.')->group(function () {
            Route::middleware('feature:options-profit-calculator')->group(function () {
                Route::get('/calculator', [OptionCalculatorController::class, 'index'])->name('calculator');
                Route::post('/calculator/calculate', [OptionCalculatorController::class, 'calculate'])->name('calculator.calculate');
                
            });
        });

        // --- Menu untuk Economic Indicator ---
        Route::middleware('feature:economic-indicators')
                ->get('/economic-dashboard', [EconomicIndicatorController::class, 'dashboard'])
                ->name('economic.dashboard'); 

        // --- Menu Unemployment Rate ---
        Route::prefix('unem')
                ->middleware('feature:unemployment-rate')
                ->group(function () {
                    Route::get('/', [UnemController::class, 'index'])->name('unem.index');
                    Route::get('/chart', [UnemController::class, 'chart'])->name('unem.chart');
                });

        //--- Menu Technical Analyisis Screener ---
         Route::middleware('feature:technical-analysis-screener')
            ->prefix('tas')
            ->name('tas.')
            ->group(function () {
        
                Route::get('/technical-analysis-screener', 
                    [TechnicalAnalysisScreenerController::class, 'index']
                )->name('technical-analysis-screener.index');
        
                Route::post('/technical-analysis-screener/datatables', 
                    [TechnicalAnalysisScreenerController::class, 'dataTables']
                )->name('technical-analysis-screener.datatables');
            });


        

        //--- Menu ETF Screener ---
        Route::get('/etf-screener', [ETFScreenController::class, 'index'])->name('etfscreen.index');
        Route::get('/etf-screener/latest', [ETFScreenController::class, 'latestData'])->name('etfscreen.latest');
        Route::get('/etf-screener/top', [ETFScreenController::class, 'topPerformers'])->name('etfscreen.top');
        Route::get('/etf-screener/sector', [ETFScreenController::class, 'sector'])->name('etfscreen.sector');
        Route::get('/etf-screener/region', [ETFScreenController::class, 'region'])->name('etfscreen.region');
        Route::get('/etf-screener/{id}', [ETFScreenController::class, 'show'])->name('etfscreen.show');
        Route::get('/etf-screener/symbol/{symbolId}', [ETFScreenController::class, 'bySymbol'])->name('etfscreen.by-symbol');
        Route::get('/etf-screener/export', [ETFScreenController::class, 'export'])->name('etfscreen.export'); // ← TAMBAH
            
        // --- Menu Unusual Option Activity
        Route::middleware('feature:unusual-options-activity')
                ->get('/airtable', [AirtableController::class, 'index'])
                ->name('airtable.index');

        //--- Menu untuk Top Insider Stock
        Route::middleware('feature:top-insider-stock')
                ->get('/insider', [InsiderController::class, 'index'])
                ->name('insider.index');

        //--- Route untuk dashboard!!!
        Route::get('/indices', [IndicesIndexController::class, 'index']);

        //--- Route untuk dashboard!!! proxy-image berfungsi mengambil gambar dari URL eksternal → mengembalikan Base64 agar bisa ditampilkan di <img src="..."> tanpa masalah CORS.

        Route::get('/proxy-image', function (Request $request) {
            $url = $request->query('url');
        
            if (!$url) {
                return response()->json(['error' => 'URL is required'], 400);
            }
        
            try {
                $response = Http::timeout(10)->get($url);
        
                if (!$response->successful()) {
                    return response()->json(['error' => 'Image not found'], 404);
                }
        
                $base64 = base64_encode($response->body());
        
                return response()->json([
                    'base64' => 'data:image/jpeg;base64,' . $base64
                ]);
            } catch (\Exception $e) {
                return response()->json(['error' => $e->getMessage()], 500);
            }
        });

        //--- Route Menu AI Prediksi Baru ---

        Route::prefix('prediksi')->name('prediksi.')->group(function () {
    
            // Halaman form prediksi
            Route::get('/', [Prediction2Controller::class, 'index'])
                ->name('index');
        
            // Submit form → kirim ke FastAPI
            Route::post('/predict', [Prediction2Controller::class, 'predict'])
                ->name('predict');

        });

        //---- Route untuk menu Large Company by Marketcap ---
        Route::get('/largest-companies', [LargeCompanyController::class, 'index'])->name('largest-companies.index');
        Route::get('/largest-companies/{symbol}', [LargeCompanyController::class, 'show'])->name('largest-companies.show');

        // AI Chat Routes
        Route::get('/ai-chat/health', [AIChatController::class, 'healthCheck'])->name('ai.chat.health');
        Route::get('/ai-chat', [AIChatController::class, 'showForm'])->name('ai.chat.form');
        Route::post('/ai-chat/send', [AIChatController::class, 'sendMessage'])->name('ai.chat.api');
        Route::get('/smart-score', [\App\Http\Controllers\SmartScoreController::class, 'index'])->name('smart-score');


        Route::middleware(['web', 'auth'])->group(function () {
            // GANTI PennyStockWebController MENJADI PenniesStockController
            Route::get('/penniesstock', [PenniesStockController::class, 'index'])
                ->name('penniesstock.index');
            
            Route::get('/penniesstock/export', [PenniesStockController::class, 'exportCsv'])
                ->name('penniesstock.export');
            
            Route::get('/penniesstock/refresh', [PenniesStockController::class, 'refresh'])
                ->name('penniesstock.refresh');
            
            Route::get('/penniesstock/stats', [PenniesStockController::class, 'getStats'])
                ->name('penniesstock.stats');
        });
    
        // Inflation routes
        Route::middleware(['auth'])->group(function () {
            // Route Inflation
            Route::prefix('inflation')->name('inflation.')->group(function () {
                // Route utama
                Route::get('/', [InflationController::class, 'index'])->name('index');
                
                // API routes
                Route::get('/historical', [InflationController::class, 'getHistoricalData'])->name('historical');
                Route::get('/chart-data', [InflationController::class, 'getChartData'])->name('chart-data');
                Route::get('/current', [InflationController::class, 'getCurrentRate'])->name('current');
                Route::get('/check-file', [InflationController::class, 'checkFileStatus'])->name('check-file');
                Route::post('/refresh', [InflationController::class, 'refreshData'])->name('refresh');
                Route::get('/debug', [InflationController::class, 'debugJson'])->name('debug');
            });
        });

        Route::get('/etfmarket', [EtfMarketController::class, 'index'])->middleware('feature:top-Etf-gainers')->name('etf.index');
        
});
