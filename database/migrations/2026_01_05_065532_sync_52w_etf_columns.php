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
        $tables = [
            'md_52w_high_etf',
            'md_52w_low_etf',
        ];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                // Ubah tipe kolom jika kolom string lama masih ada (opsional)
                if (Schema::hasColumn($tableName, 'price_str') && !Schema::hasColumn($tableName, 'price')) {
                    $table->decimal('price', 12, 2)->nullable()->change();
                }
                if (Schema::hasColumn($tableName, 'pct_change_str') && !Schema::hasColumn($tableName, 'change_pct')) {
                    $table->decimal('change_pct', 6, 2)->nullable()->change();
                }
                if (Schema::hasColumn($tableName, 'volume_str') && !Schema::hasColumn($tableName, 'volume')) {
                    $table->bigInteger('volume')->nullable()->change();
                }
                if (Schema::hasColumn($tableName, 'avg_volume_str') && !Schema::hasColumn($tableName, 'avg_volume')) {
                    $table->bigInteger('avg_volume')->nullable()->change();
                }
                if (Schema::hasColumn($tableName, 'aum_str') && !Schema::hasColumn($tableName, 'aum')) {
                    $table->bigInteger('aum')->nullable()->change();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $tables = [
            'md_52w_high_etf',
            'md_52w_low_etf',
        ];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                // Rollback tipe kolom jika perlu (opsional)
                // $table->string('price_str', 20)->change();
                // $table->string('pct_change_str', 20)->change();
                // $table->string('volume_str', 20)->change();
                // $table->string('avg_volume_str', 20)->change();
                // $table->string('aum_str', 20)->change();
            });
        }
    }
};
