<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Allow related records to be detached and preserved when a website is permanently deleted.
     */
    public function up(): void
    {
        Schema::table('adspv_maintenance_reports', function (Blueprint $table) {
            $table->dropForeign(['website_id']);
            $table->unsignedBigInteger('website_id')->nullable()->change();
            $table->foreign('website_id')->references('id')->on('adspv_websites')->nullOnDelete();
        });

        Schema::table('adspv_support_tickets', function (Blueprint $table) {
            $table->dropForeign(['website_id']);
            $table->unsignedBigInteger('website_id')->nullable()->change();
            $table->foreign('website_id')->references('id')->on('adspv_websites')->nullOnDelete();
        });

        Schema::table('adspv_documents', function (Blueprint $table) {
            $table->dropForeign(['website_id']);
            $table->foreign('website_id')->references('id')->on('adspv_websites')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('adspv_documents', function (Blueprint $table) {
            $table->dropForeign(['website_id']);
            $table->foreign('website_id')->references('id')->on('adspv_websites')->onDelete('cascade');
        });

        Schema::table('adspv_support_tickets', function (Blueprint $table) {
            $table->dropForeign(['website_id']);
            $table->unsignedBigInteger('website_id')->nullable(false)->change();
            $table->foreign('website_id')->references('id')->on('adspv_websites')->onDelete('cascade');
        });

        Schema::table('adspv_maintenance_reports', function (Blueprint $table) {
            $table->dropForeign(['website_id']);
            $table->unsignedBigInteger('website_id')->nullable(false)->change();
            $table->foreign('website_id')->references('id')->on('adspv_websites')->onDelete('restrict');
        });
    }
};
