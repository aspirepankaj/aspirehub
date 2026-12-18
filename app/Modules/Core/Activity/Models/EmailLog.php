<?php

namespace App\Modules\Core\Activity\Models;

use App\Models\User;
use App\Modules\CRM\Maintenance\Models\MaintenanceReport;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailLog extends Model
{
    protected $table = 'adspv_email_logs';

    /** @var array<string, string> */
    protected static array $capturedBodies = [];

    protected $fillable = [
        'sender_id',
        'recipient_email',
        'subject',
        'body',
        'status',
        'error_message',
        'report_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (EmailLog $log) {
            if (empty($log->body) && !empty($log->recipient_email)) {
                $captured = static::consumeCapturedBody((string) $log->recipient_email);
                if ($captured !== null) {
                    $log->body = $captured;
                }
            }
        });
    }

    public static function captureSentBody(string $recipientEmail, ?string $htmlBody): void
    {
        $key = strtolower(trim($recipientEmail));
        if ($key !== '' && $htmlBody !== null && $htmlBody !== '') {
            static::$capturedBodies[$key] = $htmlBody;
        }
    }

    public static function consumeCapturedBody(string $recipientEmail): ?string
    {
        $key = strtolower(trim($recipientEmail));
        if ($key === '' || !isset(static::$capturedBodies[$key])) {
            return null;
        }
        $html = static::$capturedBodies[$key];
        unset(static::$capturedBodies[$key]);
        return $html;
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(MaintenanceReport::class, 'report_id');
    }
}
