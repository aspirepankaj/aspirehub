<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create predetermined Local Map Grid configs and monthly historical scan runs.
     */
    public function up(): void
    {
        Schema::create('adspv_local_grid_configs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('website_id');
            $table->string('title', 160);
            $table->string('location', 160);
            $table->string('address', 255)->nullable();
            $table->string('keyword', 200);
            $table->decimal('center_lat', 10, 7);
            $table->decimal('center_lng', 10, 7);
            $table->string('target_cid', 80);
            $table->string('target_domain', 255)->nullable();
            $table->string('category', 160)->nullable();
            $table->decimal('rating', 3, 2)->nullable();
            $table->unsignedInteger('votes')->nullable();
            $table->unsignedTinyInteger('rows')->default(5);
            $table->unsignedTinyInteger('cols')->default(5);
            $table->decimal('spacing_mi', 5, 2)->default(1.00);
            $table->unsignedTinyInteger('zoom')->default(14);
            $table->unsignedSmallInteger('depth')->default(20);
            $table->string('device', 30)->default('desktop');
            $table->string('os', 30)->default('windows');
            $table->boolean('search_this_area')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('website_id')
                ->references('id')
                ->on('adspv_websites')
                ->cascadeOnDelete();
            $table->index(['website_id', 'is_active']);
        });

        Schema::create('adspv_local_grid_runs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('grid_config_id');
            $table->unsignedBigInteger('website_id');
            $table->string('run_month', 7);
            $table->date('scan_date');
            $table->string('status', 20)->default('pending');
            $table->unsignedSmallInteger('total_pins')->default(25);
            $table->unsignedSmallInteger('posted_pins')->default(0);
            $table->unsignedSmallInteger('collected_pins')->default(0);
            $table->unsignedSmallInteger('found_count')->default(0);
            $table->unsignedSmallInteger('top1_count')->default(0);
            $table->unsignedSmallInteger('top3_count')->default(0);
            $table->decimal('arp', 5, 2)->nullable();
            $table->decimal('atrp', 5, 2)->nullable();
            $table->decimal('solv_pct', 5, 1)->nullable();
            $table->longText('pins_data')->nullable();
            $table->longText('competitors_data')->nullable();
            $table->longText('task_ids')->nullable();
            $table->string('map_image_path', 255)->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedBigInteger('triggered_by')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->foreign('grid_config_id')
                ->references('id')
                ->on('adspv_local_grid_configs')
                ->cascadeOnDelete();
            $table->foreign('website_id')
                ->references('id')
                ->on('adspv_websites')
                ->cascadeOnDelete();
            $table->index(['grid_config_id', 'run_month']);
            $table->index(['website_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('adspv_local_grid_runs');
        Schema::dropIfExists('adspv_local_grid_configs');
    }
};
