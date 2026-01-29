<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('md_company_overviews', function (Blueprint $table) {
            $table->id();

            $table->string('symbol', 16)->index()->unique();
            $table->string('asset_type', 50)->nullable();
            $table->string('name', 255)->nullable();
            $table->text('description')->nullable();
            $table->string('cik', 20)->nullable();
            $table->string('exchange', 50)->nullable();
            $table->string('currency', 10)->nullable();
            $table->string('country', 64)->nullable();
            $table->string('sector', 128)->nullable();
            $table->string('industry', 180)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('official_site', 255)->nullable();
            $table->string('fiscal_year_end', 20)->nullable();

            $table->date('latest_quarter')->nullable();

            $table->unsignedBigInteger('market_capitalization')->nullable();
            $table->unsignedBigInteger('ebitda')->nullable();

            $table->decimal('pe_ratio', 20, 6)->nullable();
            $table->decimal('peg_ratio', 20, 6)->nullable();
            $table->decimal('book_value', 20, 6)->nullable();
            $table->decimal('dividend_per_share', 20, 6)->nullable();
            $table->decimal('dividend_yield', 20, 6)->nullable();
            $table->decimal('eps', 20, 6)->nullable();
            $table->decimal('revenue_per_share_ttm', 20, 6)->nullable();
            $table->decimal('profit_margin', 20, 6)->nullable();
            $table->decimal('operating_margin_ttm', 20, 6)->nullable();
            $table->decimal('return_on_assets_ttm', 20, 6)->nullable();
            $table->decimal('return_on_equity_ttm', 20, 6)->nullable();

            $table->unsignedBigInteger('revenue_ttm')->nullable();
            $table->unsignedBigInteger('gross_profit_ttm')->nullable();
            $table->decimal('diluted_eps_ttm', 20, 6)->nullable();
            $table->decimal('quarterly_earnings_growth_yoy', 20, 6)->nullable();
            $table->decimal('quarterly_revenue_growth_yoy', 20, 6)->nullable();

            $table->decimal('analyst_target_price', 20, 6)->nullable();
            $table->integer('analyst_rating_strong_buy')->nullable();
            $table->integer('analyst_rating_buy')->nullable();
            $table->integer('analyst_rating_hold')->nullable();
            $table->integer('analyst_rating_sell')->nullable();
            $table->integer('analyst_rating_strong_sell')->nullable();

            $table->decimal('trailing_pe', 20, 6)->nullable();
            $table->decimal('forward_pe', 20, 6)->nullable();
            $table->decimal('price_to_sales_ratio_ttm', 20, 6)->nullable();
            $table->decimal('price_to_book_ratio', 20, 6)->nullable();
            $table->decimal('ev_to_revenue', 20, 6)->nullable();
            $table->decimal('ev_to_ebitda', 20, 6)->nullable();
            $table->decimal('beta', 20, 6)->nullable();

            $table->decimal('week_52_high', 20, 6)->nullable();
            $table->decimal('week_52_low', 20, 6)->nullable();
            $table->decimal('moving_avg_50_day', 20, 6)->nullable();
            $table->decimal('moving_avg_200_day', 20, 6)->nullable();

            $table->unsignedBigInteger('shares_outstanding')->nullable();
            $table->unsignedBigInteger('shares_float')->nullable();
            $table->decimal('percent_insiders', 20, 6)->nullable();
            $table->decimal('percent_institutions', 20, 6)->nullable();

            $table->date('dividend_date')->nullable();
            $table->date('ex_dividend_date')->nullable();

            $table->json('raw')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('md_company_overviews');
    }
};
