<?php

use App\Models\EmailTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('adspv_email_templates')) {
            Schema::create('adspv_email_templates', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->string('name');
                $table->string('description')->nullable();
                $table->string('subject');
                $table->string('heading');
                $table->string('subheading')->nullable();
                $table->longText('body');
                $table->string('button_text')->nullable();
                $table->json('placeholders')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        $now = now();
        foreach (EmailTemplate::defaultTemplates() as $template) {
            $exists = DB::table('adspv_email_templates')->where('key', $template['key'])->exists();
            if (!$exists) {
                DB::table('adspv_email_templates')->insert([
                    'key' => $template['key'],
                    'name' => $template['name'],
                    'description' => $template['description'],
                    'subject' => $template['subject'],
                    'heading' => $template['heading'],
                    'subheading' => $template['subheading'],
                    'body' => $template['body'],
                    'button_text' => $template['button_text'],
                    'placeholders' => json_encode($template['placeholders']),
                    'is_active' => $template['is_active'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('adspv_email_templates');
    }
};
