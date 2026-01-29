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
        Schema::table('md_etf_screener_snapshots', function (Blueprint $table) {
            if (!Schema::hasColumn('md_etf_screener_snapshots', 'high_52w')) {
                $table->decimal('high_52w', 12, 2)->nullable()->after('price');
            }
            if (!Schema::hasColumn('md_etf_screener_snapshots', 'low_52w')) {
                $table->decimal('low_52w', 12, 2)->nullable()->after('high_52w');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('md_etf_screener_snapshots', function (Blueprint $table) {
            $table->dropColumn(['high_52w', 'low_52w']);
        });
    }
};
