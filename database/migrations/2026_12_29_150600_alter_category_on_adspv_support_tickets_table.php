<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('adspv_support_tickets', function (Blueprint $table) {
            $table->string('category', 50)->default('general')->change();
        });
    }

    public function down(): void
    {
        Schema::table('adspv_support_tickets', function (Blueprint $table) {
            $table->enum('category', ['technical', 'billing', 'maintenance', 'general'])->default('general')->change();
        });
    }
};
