<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $tables = [
            'md_losers_etf',
            'md_most_active_etf',
            'md_unusual_volume_etf',
            'md_52w_high_etf',
            'md_52w_low_etf',
        ];

        foreach ($tables as $table) {

            // PRICE
            if (Schema::hasColumn($table, 'price_str') && !Schema::hasColumn($table, 'price')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->decimal('price', 12, 2)->nullable();
                });

                DB::statement("
                    UPDATE {$table}
                    SET price = NULLIF(price_str, '')
                ");

                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('price_str');
                });
            }

            // CHANGE %
            if (Schema::hasColumn($table, 'pct_change_str') && !Schema::hasColumn($table, 'change_pct')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->decimal('change_pct', 6, 2)->nullable();
                });

                DB::statement("
                    UPDATE {$table}
                    SET change_pct = NULLIF(pct_change_str, '')
                ");

                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('pct_change_str');
                });
            }

            // VOLUME
            if (Schema::hasColumn($table, 'volume_str') && !Schema::hasColumn($table, 'volume')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->bigInteger('volume')->nullable();
                });

                DB::statement("
                    UPDATE {$table}
                    SET volume = NULLIF(volume_str, '')
                ");

                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('volume_str');
                });
            }

            // AVG VOLUME
            if (Schema::hasColumn($table, 'avg_volume_str') && !Schema::hasColumn($table, 'avg_volume')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->bigInteger('avg_volume')->nullable();
                });

                DB::statement("
                    UPDATE {$table}
                    SET avg_volume = NULLIF(avg_volume_str, '')
                ");

                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('avg_volume_str');
                });
            }

            // AUM
            if (Schema::hasColumn($table, 'aum_str') && !Schema::hasColumn($table, 'aum')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->bigInteger('aum')->nullable();
                });

                DB::statement("
                    UPDATE {$table}
                    SET aum = NULLIF(aum_str, '')
                ");

                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('aum_str');
                });
            }
        }
    }

    public function down()
    {
        //
    }
};