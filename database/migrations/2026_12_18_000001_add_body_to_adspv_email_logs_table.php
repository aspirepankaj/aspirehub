<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('adspv_email_logs', 'body')) {
            Schema::table('adspv_email_logs', function (Blueprint $table) {
                $table->longText('body')->nullable()->after('subject');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('adspv_email_logs', 'body')) {
            Schema::table('adspv_email_logs', function (Blueprint $table) {
                $table->dropColumn('body');
            });
        }
    }
};
