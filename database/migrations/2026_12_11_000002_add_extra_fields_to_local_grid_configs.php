<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('adspv_local_grid_configs', function (Blueprint $table) {
            $table->string('short_name', 120)->nullable()->after('title');
            $table->string('region', 120)->nullable()->after('location');
            $table->string('site_type', 60)->default('clinic')->after('target_domain');
            $table->string('view_by', 30)->default('location')->after('site_type');
        });
    }

    public function down(): void
    {
        Schema::table('adspv_local_grid_configs', function (Blueprint $table) {
            $table->dropColumn(['short_name', 'region', 'site_type', 'view_by']);
        });
    }
};
