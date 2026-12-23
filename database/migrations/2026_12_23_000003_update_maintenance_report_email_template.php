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

        $defaults = EmailTemplate::defaultTemplates();
        $tpl = $defaults['maintenance_report'] ?? null;
        if (!$tpl) {
            return;
        }

        DB::table('adspv_email_templates')->updateOrInsert(
            ['key' => 'maintenance_report'],
            [
                'name' => $tpl['name'],
                'description' => $tpl['description'],
                'subject' => $tpl['subject'],
                'heading' => $tpl['heading'],
                'subheading' => $tpl['subheading'],
                'body' => $tpl['body'],
                'button_text' => $tpl['button_text'],
                'placeholders' => json_encode($tpl['placeholders']),
                'is_active' => $tpl['is_active'],
                'updated_at' => now(),
            ]
        );

        EmailTemplate::clearCache('maintenance_report');
    }

    public function down(): void
    {
        //
    }
};
