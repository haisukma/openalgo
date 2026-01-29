<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Config;

use App\Repositories\Interfaces\CompanyDividendApiRepositoryInterface;
use App\Repositories\CompanyDividendApiRepository;
use App\Services\Interfaces\CompanyDividendApiServiceInterface;
use App\Services\CompanyDividendApiService;
use App\Services\Interfaces\CompanyOverviewServiceInterface;
use App\Services\CompanyOverviewService;
use App\Repositories\Interfaces\CompanyOverviewRepositoryInterface;
use App\Repositories\AlphaVantageCompanyOverviewRepository;

use App\Services\Interfaces\CompanyEtfServiceInterface;
use App\Services\CompanyEtfService;
use App\Repositories\Interfaces\CompanyEtfRepositoryInterface;
use App\Repositories\CompanyEtfRepository;

use App\Repositories\Interfaces\CompanyFinancialsRepositoryInterface;
use App\Repositories\AlphaVantageCompanyFinancialsRepository;
use App\Services\Interfaces\CompanyFinancialsServiceInterface;
use App\Services\CompanyFinancialsService;

use App\Repositories\Interfaces\EarningsCalendarRepositoryInterface;
use App\Repositories\EarningsCalendarRepository;
use App\Services\Interfaces\EarningsCalendarServiceInterface;
use App\Services\EarningsCalendarService;

use App\Repositories\Interfaces\CompanyEarningsRepositoryInterface;
use App\Repositories\CompanyEarningsRepository;

use App\Services\Interfaces\CompanyEarningsServiceInterface;
use App\Services\CompanyEarningsService;

use App\Repositories\Interfaces\NewsSentimentRepositoryInterface;
use App\Repositories\NewsSentimentRepository;
use App\Services\Interfaces\NewsSentimentServiceInterface;
use App\Services\NewsSentimentService;

use App\Services\Interfaces\CompanyStatisticsServiceInterface;
use App\Services\CompanyStatisticsService;

use App\Services\Interfaces\BuybackServiceInterface;
use App\Services\BuybackService;

use App\Services\Interfaces\AiStockServiceInterface;
use App\Services\AiStockService;

use App\Repositories\Interfaces\TrendingStocksRepositoryInterface;
use App\Repositories\TrendingStocksRepository;

use App\Repositories\MarketHolidayRepository;
use App\Services\MarketHolidayService;

use App\Repositories\Interfaces\EconomicIndicatorRepositoryInterface;
use App\Repositories\EconomicIndicatorRepository;

use App\Repositories\Interfaces\StockSplitRepositoryInterface;
use App\Repositories\StockSplitRepository;

use App\Repositories\IPORepositoryInterface;
use App\Repositories\CSVIPORepository;
use App\Services\IPOServiceInterface;
use App\Services\IPOService;

use App\Repositories\Interfaces\EtfRepositoryInterface;
use App\Repositories\CsvEtfRepository;
use App\Services\Interfaces\EtfServiceInterface;
use App\Services\EtfService;

use App\Repositories\Interfaces\EconomicCalendarRepositoryInterface;
use App\Repositories\CsvEconomicCalendarRepository;
use App\Services\Interfaces\EconomicCalendarServiceInterface;
use App\Services\EconomicCalendarService;

use App\Repositories\Interfaces\UnemRepositoryInterface;
use App\Repositories\UnemRepository;
use App\Services\Interfaces\UnemServiceInterface;
use App\Services\UnemService;

use App\Repositories\Interfaces\TechnicalAnalysisScreenerRepositoryInterface;
use App\Repositories\TechnicalAnalysisScreenerRepository;
use App\Services\Interfaces\TechnicalAnalysisScreenerServiceInterface;
use App\Services\TechnicalAnalysisScreenerService;

use App\Repositories\Interfaces\ScreenerRepositoryInterface;
use App\Repositories\ScreenerRepository;
use App\Services\Interfaces\ScreenerServiceInterface;
use App\Services\ScreenerService;

use App\Repositories\Interfaces\StockChartRepositoryInterface;
use App\Repositories\StockChartRepository;

// use App\Services\Interfaces\ETFScreenServiceInterface;
// use App\Services\ETFScreenService;
// use App\Repositories\Interfaces\ETFScreenRepositoryInterface;
// use App\Repositories\AlphaVantageRepository;

use App\Repositories\Interfaces\PennyScreenerRepositoryInterface;
use App\Repositories\PennyScreenerRepository;
use App\Services\Interfaces\PennyScreenerServiceInterface;
use App\Services\PennyScreenerService;

use App\Repositories\Interfaces\OptionRepositoryInterface;
use App\Repositories\OptionRepository;
use App\Services\Interfaces\OptionServiceInterface;
use App\Services\OptionService;

use App\Repositories\Interfaces\OpenInterestRepositoryInterface;
use App\Repositories\OpenInterestRepository;
use App\Services\Interfaces\OpenInterestServiceInterface;
use App\Services\OpenInterestService;

use App\Repositories\Interfaces\AirtableRepositoryInterface;
use App\Repositories\AirtableRepository;
use App\Services\Interfaces\AirtableServiceInterface;
use App\Services\AirtableService;

use App\Repositories\Interfaces\InsiderRepositoryInterface;
use App\Repositories\InsiderRepository;
use App\Services\Interfaces\InsiderServiceInterface;
use App\Services\InsiderService;

use App\Repositories\Interfaces\StockRTPriceRepositoryInterface;
use App\Repositories\StockRTPriceRepository;
use App\Services\Interfaces\StockRTPriceServiceInterface;
use App\Services\StockRTPriceService;

use App\Services\Interfaces\OptionCalculatorServiceInterface;
use App\Services\OptionCalculatorService;
use App\Repositories\Interfaces\OptionCalculatorRepositoryInterface;
use App\Repositories\OptionCalculatorRepository;

use App\Services\Interfaces\IndicesIndexServiceInterface;
use App\Services\IndicesIndexService;
use App\Repositories\Interfaces\IndicesIndexRepositoryInterface;
use App\Repositories\IndicesIndexRepository;

use App\Repositories\Interfaces\DividendYieldCalculatorRepositoryInterface;
use App\Repositories\DividendYieldCalculatorRepository;
use App\Services\Interfaces\DividendYieldCalculatorServiceInterface;
use App\Services\DividendYieldCalculatorService;

use App\Repositories\Interfaces\MarketMovers2RepositoryInterface;
use App\Repositories\MarketMovers2Repository;
use App\Services\Interfaces\MarketMovers2ServiceInterface;
use App\Services\MarketMovers2Service;

use App\Repositories\TopCompaniesRepository;
use App\Repositories\Interfaces\TopCompaniesRepositoryInterface;
use App\Services\TopCompaniesService;
use App\Services\Interfaces\TopCompaniesServiceInterface;

use App\Services\Interfaces\Prediction2ServiceInterface;
use App\Services\Prediction2Service;
use App\Repositories\Interfaces\Prediction2RepositoryInterface;
use App\Repositories\Prediction2Repository;

use App\Repositories\LargeCompanyRepository;
use App\Repositories\Interfaces\LargeCompanyRepositoryInterface;
use App\Services\LargeCompanyService;
use App\Services\Interfaces\LargeCompanyServiceInterface;

use App\Services\AIChatService;
use App\Services\Interfaces\AIChatServiceInterface;
use App\Repositories\AIChatRepository;
use App\Repositories\Interfaces\AIChatRepositoryInterface;

use App\Services\Interfaces\SmartScoreServiceInterface;
use App\Services\SmartScoreService;
use App\Repositories\Interfaces\SmartScoreRepositoryInterface;
use App\Repositories\SmartScoreRepository;

use App\Services\Interfaces\PennyStockServiceInterface;
use App\Services\PennyStockService;
use App\Repositories\Interfaces\PennyStockRepositoryInterface;
use App\Repositories\PennyStockRepository;

use App\Services\EtfScreenerService;
use App\Services\Interfaces\EtfScreenerServiceInterface;
use App\Repositories\EtfScreenerRepository;
use App\Repositories\Interfaces\EtfScreenerRepositoryInterface;

use App\Repositories\Interfaces\EtfMarketRepositoryInterface;
use App\Repositories\EtfMarketRepository;
use App\Services\Interfaces\EtfMarketServiceInterface;
use App\Services\EtfMarketService;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(CompanyDividendApiRepositoryInterface::class, CompanyDividendApiRepository::class);
        $this->app->bind(CompanyDividendApiServiceInterface::class, CompanyDividendApiService::class);

        $this->app->bind(CompanyOverviewRepositoryInterface::class, AlphaVantageCompanyOverviewRepository::class);
        $this->app->bind(CompanyOverviewServiceInterface::class, CompanyOverviewService::class);

        $this->app->bind(EtfScreenerRepositoryInterface::class, EtfScreenerRepository::class);
        $this->app->bind(EtfScreenerServiceInterface::class, EtfScreenerService::class);

        $this->app->bind(CompanyFinancialsRepositoryInterface::class, AlphaVantageCompanyFinancialsRepository::class);
        $this->app->bind(CompanyFinancialsServiceInterface::class, CompanyFinancialsService::class);


        $this->app->bind(EarningsCalendarRepositoryInterface::class, EarningsCalendarRepository::class);
        $this->app->bind(EarningsCalendarServiceInterface::class, EarningsCalendarService::class);

        $this->app->bind(
            \App\Services\Interfaces\CompanyDividendServiceInterface::class,
            \App\Services\CompanyDividendService::class
        );

        $this->app->bind(CompanyEarningsRepositoryInterface::class, CompanyEarningsRepository::class);
        $this->app->bind(CompanyEarningsServiceInterface::class, CompanyEarningsService::class);


        // Repo indikator
        $this->app->bind(
            \App\Repositories\Interfaces\TechnicalIndicatorRepositoryInterface::class,
            \App\Repositories\TechnicalIndicatorRepository::class
        );

        $this->app->bind(
            \App\Services\Interfaces\CompanyAiAnalysisServiceInterface::class,
            \App\Services\CompanyAiAnalysisService::class
        );

        $this->app->bind(
            \App\Repositories\Interfaces\HistoricalPriceRepositoryInterface::class,
            \App\Repositories\HistoricalPriceRepository::class
        );

        // AppServiceProvider@register
        $this->app->bind(\App\Repositories\Interfaces\CompanyFinancialsRepositoryInterface::class, \App\Repositories\CompanyFinancialsRepository::class);
        $this->app->bind(\App\Services\Interfaces\CompanyFinancialsServiceInterface::class, \App\Services\CompanyFinancialsService::class);


        $this->app->bind(NewsSentimentRepositoryInterface::class, NewsSentimentRepository::class);
        $this->app->bind(NewsSentimentServiceInterface::class, NewsSentimentService::class);

        $this->app->bind(CompanyStatisticsServiceInterface::class, CompanyStatisticsService::class);

        $this->app->bind(
            \App\Services\Interfaces\PriceFeedServiceInterface::class,
            \App\Services\PriceFeedService::class
        );

        $this->app->bind(
            \App\Services\Interfaces\CompanyTechnicalServiceInterface::class,
            \App\Services\CompanyTechnicalService::class
        );

        $this->app->bind(
            \App\Repositories\Interfaces\CompanyTechnicalRepositoryInterface::class,
            \App\Repositories\CompanyTechnicalRepository::class
        );
        $this->app->bind(
            \App\Services\Interfaces\CompanyTechnicalServiceInterface::class,
            \App\Services\CompanyTechnicalService::class
        );
        $this->app->bind(
            BuybackServiceInterface::class,
            BuybackService::class
        );
        
        $this->app->bind(AiStockServiceInterface::class, AiStockService::class);

        $this->app->bind(
            TrendingStocksRepositoryInterface::class,
            TrendingStocksRepository::class
        );

        $this->app->singleton(MarketHolidayRepository::class);
        $this->app->singleton(MarketHolidayService::class);

        $this->app->bind(
            EconomicIndicatorRepositoryInterface::class,
            EconomicIndicatorRepository::class
        );

        $this->app->bind(
            StockSplitRepositoryInterface::class,
            StockSplitRepository::class
        );

        $this->app->bind(IPORepositoryInterface::class, CSVIPORepository::class);
        $this->app->bind(IPOServiceInterface::class, IPOService::class);

        $this->app->bind(EtfRepositoryInterface::class, CsvEtfRepository::class);
        $this->app->bind(EtfServiceInterface::class, EtfService::class);

        $this->app->bind(EconomicCalendarRepositoryInterface::class, CsvEconomicCalendarRepository::class);
        $this->app->bind(EconomicCalendarServiceInterface::class, EconomicCalendarService::class);

        $this->app->bind(UnemRepositoryInterface::class, UnemRepository::class);
        $this->app->bind(UnemServiceInterface::class, UnemService::class);

        $this->app->bind(
        TechnicalAnalysisScreenerRepositoryInterface::class,
        TechnicalAnalysisScreenerRepository::class
        );
    
        $this->app->bind(
            TechnicalAnalysisScreenerServiceInterface::class,
            TechnicalAnalysisScreenerService::class
        );

         $this->app->bind(
            ScreenerRepositoryInterface::class,
            ScreenerRepository::class
        );

        $this->app->bind(
            ScreenerServiceInterface::class,
            ScreenerService::class
        );

        $this->app->bind(StockChartRepositoryInterface::class, StockChartRepository::class);

        // $this->app->bind(
        //     \App\Services\Interfaces\ETFScreenServiceInterface::class,
        //     \App\Services\ETFScreenService::class
        // );
        
        // $this->app->bind(
        //     \App\Repositories\Interfaces\ETFScreenRepositoryInterface::class,
        //     \App\Repositories\AlphaVantageRepository::class
        // );

        $this->app->bind(PennyScreenerServiceInterface::class, PennyScreenerService::class);
        $this->app->bind(PennyScreenerRepositoryInterface::class, PennyScreenerRepository::class);

        $this->app->bind(OptionRepositoryInterface::class, OptionRepository::class);
        $this->app->bind(OptionServiceInterface::class, OptionService::class);

        $this->app->bind(OpenInterestRepositoryInterface::class, OpenInterestRepository::class);
        $this->app->bind(OpenInterestServiceInterface::class, OpenInterestService::class);

        $this->app->bind(AirtableRepositoryInterface::class, AirtableRepository::class);
        $this->app->bind(AirtableServiceInterface::class, AirtableService::class);

        $this->app->bind(InsiderRepositoryInterface::class, InsiderRepository::class);
        $this->app->bind(InsiderServiceInterface::class, InsiderService::class);

        $this->app->bind(StockRTPriceRepositoryInterface::class,StockRTPriceRepository::class);
        $this->app->bind(StockRTPriceServiceInterface::class,StockRTPriceService::class);

        $this->app->bind(OptionCalculatorServiceInterface::class, OptionCalculatorService::class);
        $this->app->bind(OptionCalculatorRepositoryInterface::class, OptionCalculatorRepository::class);

        $this->app->bind(IndicesIndexRepositoryInterface::class, IndicesIndexRepository::class);
        $this->app->bind(IndicesIndexServiceInterface::class, IndicesIndexService::class);

        $this->app->bind(DividendYieldCalculatorRepositoryInterface::class, DividendYieldCalculatorRepository::class);
        $this->app->bind(DividendYieldCalculatorServiceInterface::class, DividendYieldCalculatorService::class);

        $this->app->bind(MarketMovers2RepositoryInterface::class, MarketMovers2Repository::class);
        $this->app->bind(MarketMovers2ServiceInterface::class, MarketMovers2Service::class);

        $this->app->bind(TopCompaniesRepositoryInterface::class,TopCompaniesRepository::class);
        $this->app->bind(TopCompaniesServiceInterface::class,TopCompaniesService::class);

        $this->app->bind(Prediction2ServiceInterface::class, Prediction2Service::class);
        $this->app->bind(Prediction2RepositoryInterface::class,Prediction2Repository::class);

        $this->app->bind(LargeCompanyRepositoryInterface::class, LargeCompanyRepository::class);
        $this->app->bind(LargeCompanyServiceInterface::class, LargeCompanyService::class);

        $this->app->bind(AIChatRepositoryInterface::class, AIChatRepository::class);
        $this->app->bind(AIChatServiceInterface::class, AIChatService::class);

        $this->app->bind(SmartScoreServiceInterface::class,SmartScoreService::class);
        $this->app->bind(SmartScoreRepositoryInterface::class,SmartScoreRepository::class);

        $this->app->bind(PennyStockRepositoryInterface::class,PennyStockRepository::class);
        $this->app->bind(PennyStockServiceInterface::class,function ($app) {return new PennyStockService($app->make(PennyStockRepositoryInterface::class));});

        $this->app->bind(EtfMarketRepositoryInterface::class,EtfMarketRepository::class);
        $this->app->bind(EtfMarketServiceInterface::class,EtfMarketService::class);


        
    }
        
    

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultStringLength(191);

        $settings = captchaSettings();
        if (!empty($settings['google_recaptcha_secret'])) {
            Config::set('captcha.secret', $settings['google_recaptcha_secret']);
        }
        if (!empty($settings['google_recaptcha_key'])) {
            Config::set('captcha.sitekey', $settings['google_recaptcha_key']);
        }
    }
}
