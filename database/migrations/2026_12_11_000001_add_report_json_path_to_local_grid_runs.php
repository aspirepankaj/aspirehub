<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add report_json_path to store heavy pins/competitors payloads in storage/app/adscljson.
     */
    public function up(): void
    {
        Schema::table('adspv_local_grid_runs', function (Blueprint $table) {
            $table->string('report_json_path', 255)->nullable()->after('map_image_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('adspv_local_grid_runs', function (Blueprint $table) {
            $table->dropColumn('report_json_path');
        });
    }
};
