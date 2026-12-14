<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Align DataForSEO Maps scan defaults with standard mobile/android/depth=100/search_this_area=false config.
     */
    public function up(): void
    {
        Schema::table('adspv_local_grid_configs', function (Blueprint $table) {
            $table->unsignedSmallInteger('depth')->default(100)->change();
            $table->string('device', 30)->default('mobile')->change();
            $table->string('os', 30)->default('android')->change();
            $table->boolean('search_this_area')->default(false)->change();
        });

        DB::table('adspv_local_grid_configs')->update([
            'depth' => 100,
            'device' => 'mobile',
            'os' => 'android',
            'search_this_area' => false,
        ]);
    }

    public function down(): void
    {
        Schema::table('adspv_local_grid_configs', function (Blueprint $table) {
            $table->unsignedSmallInteger('depth')->default(20)->change();
            $table->string('device', 30)->default('desktop')->change();
            $table->string('os', 30)->default('windows')->change();
            $table->boolean('search_this_area')->default(true)->change();
        });
    }
};
