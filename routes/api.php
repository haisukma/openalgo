<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebhookStripeController;
use App\Http\Controllers\Api\CompanyDividendApiController;
use App\Services\MdSymbolSyncService;
use App\Http\Controllers\Api\CompanyOverviewApiController;
use App\Http\Controllers\Api\CompanyEtfApiController;
use App\Http\Controllers\Api\CompanyIncomeStatementApiController;
use App\Http\Controllers\Api\EarningsCalendarApiController;
// use App\Http\Controllers\ETFScreenController;
use App\Http\Controllers\PennyScreenerController;
use App\Http\Controllers\IndicesIndexController;





/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

//-------------------------------Stripe Payment Webhook-------------------------------------------
Route::prefix('stripe')->name('stripe.')
    ->controller(WebhookStripeController::class)
    ->group(function () {
        Route::post('payment-webhook', 'checkout')->name('payment.webhook');
    });

// Route::middleware('auth:sanctum')->group(function () {
Route::post('/v1/admin/sync/listings', function (Request $r, MdSymbolSyncService $svc) {
    $mode = $r->input('mode', 'active');
    if ($mode === 'active') return $svc->syncActive();
    if ($mode === 'delisted') {
        $date = $r->string('date');
        abort_unless($date, 400, 'date is required for delisted');
        return ['marked' => $svc->syncDelistedByDate($date)];
    }
    abort(400, 'Invalid mode');
});
// });

// Route untuk ETFScreener
// Route::get('/etfs', [ETFScreenController::class, 'list']);
// Route::get('/etfs/{symbol}/quote', [ETFScreenController::class, 'quote']);
// Route::get('/etfs/{symbol}/timeseries', [ETFScreenController::class, 'timeseries']);
// Penny Stock Screener 
Route::get('/penny-stocks', [PennyScreenerController::class, 'getPennyStocks']);

Route::get('/indices', [IndicesIndexController::class, 'index']);
