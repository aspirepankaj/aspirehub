<?php

use App\Models\EmailTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('adspv_email_templates')) {
            return;
        }

        $now = now();
        foreach (EmailTemplate::defaultTemplates() as $template) {
            DB::table('adspv_email_templates')->updateOrInsert(
                ['key' => $template['key']],
                [
                    'name' => $template['name'],
                    'description' => $template['description'],
                    'subject' => $template['subject'],
                    'heading' => $template['heading'],
                    'subheading' => $template['subheading'],
                    'body' => $template['body'],
                    'button_text' => $template['button_text'],
                    'placeholders' => json_encode($template['placeholders']),
                    'is_active' => $template['is_active'],
                    'updated_at' => $now,
                ]
            );
            EmailTemplate::clearCache($template['key']);
        }
    }

    public function down(): void
    {
        //
    }
};
