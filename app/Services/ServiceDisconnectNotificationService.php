<?php

namespace App\Services;

use App\Mail\ServiceDisconnectAlertMail;
use App\Models\Notification;
use App\Models\Setting;
use App\Models\User;
use App\Modules\Core\Activity\Models\ActivityLog;
use App\Modules\Core\Activity\Models\EmailLog;
use App\Modules\CRM\Websites\Models\WebsiteIntegration;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ServiceDisconnectNotificationService
{
    private const COOLDOWN_HOURS = 6;

    /**
     * Human-readable service names keyed by integration_type.
     */
    public static function serviceLabel(string $integrationType): string
    {
        return match (strtolower($integrationType)) {
            'ga4' => 'Google Analytics (GA4)',
            'gsc' => 'Google Search Console',
            'gads' => 'Google Ads',
            'gbp' => 'Google Business Profile',
            'youtube' => 'YouTube',
            'facebook' => 'Facebook / Instagram',
            'linkedin' => 'LinkedIn',
            'keyword' => 'Keyword.com',
            default => strtoupper($integrationType),
        };
    }

    /**
     * Clear deduplication cooldown when an integration reconnects.
     */
    public static function clearCooldown(int $integrationId): void
    {
        Cache::forget(self::cooldownKey($integrationId));
    }

    /**
     * Notify Admin (in-app notification + Admin Email) when an integration disconnects or loses access,
     * provided Service Disconnect Notification is enabled in Admin -> Settings -> Misc.
     */
    public static function notify(WebsiteIntegration $integration, string $reason = 'Integration disconnected or access lost.'): void
    {
        if (Setting::getBool('disable_service_disconnect_notification', false)) {
            return;
        }

        if ($integration->id && Cache::has(self::cooldownKey($integration->id))) {
            return;
        }

        $integration->loadMissing('website.client.user');
        $website = $integration->website;
        $client = $website?->client;

        if (!$website || !$client) {
            return;
        }

        $clientName = $client->company_name ?: ($client->user?->name ?: "Client #{$client->id}");
        $websiteName = $website->site_name ?: ($website->domain_url ?: "Website #{$website->id}");
        $serviceName = self::serviceLabel((string) $integration->integration_type);
        $detectedAt = now()->format('d M Y, h:i A');

        $fullUrl = route('admin.clients.detail', ['id' => $client->id]);
        $actionUrl = (parse_url($fullUrl, PHP_URL_PATH) ?: $fullUrl) . '?tab=integrations';
        $absoluteClientUrl = rtrim((string) config('app.url'), '/') . $actionUrl;

        // 1. In-app notifications for all Admin users
        $adminUsers = User::whereHas('admin')->get();
        $title = "{$serviceName} Disconnected — {$clientName}";
        $message = "{$serviceName} for {$clientName} ({$websiteName}) disconnected. {$reason}";

        foreach ($adminUsers as $adminUser) {
            Notification::create([
                'user_id' => $adminUser->id,
                'ticket_id' => null,
                'ticket_number' => null,
                'title' => $title,
                'message' => $message,
                'sender_name' => 'System Alert',
                'sender_type' => 'system',
                'sender_user_id' => Auth::id(),
                'action_url' => $actionUrl,
                'is_read' => false,
            ]);
        }

        // 2. Email alert to configured Admin Email(s) & CC Email(s) (Settings -> Misc)
        $parseEmails = static function (string $settingKey): array {
            $raw = trim((string) Setting::getValue($settingKey, ''));
            return collect(explode(',', $raw))
                ->map(fn($e) => trim($e))
                ->filter(fn($e) => $e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL))
                ->unique(fn($e) => strtolower($e))
                ->values()
                ->all();
        };

        $adminEmails = $parseEmails('admin_notification_email');
        $toLower = array_map('strtolower', $adminEmails);
        $ccEmails = array_values(array_filter(
            $parseEmails('admin_notification_cc_email'),
            fn($e) => !in_array(strtolower($e), $toLower, true)
        ));

        $loggedRecipients = implode(', ', $adminEmails);
        $loggedCc = implode(', ', $ccEmails);
        $loggedAll = $loggedCc !== ''
            ? ($loggedRecipients !== '' ? "{$loggedRecipients} (CC: {$loggedCc})" : "CC: {$loggedCc}")
            : $loggedRecipients;

        if (!empty($adminEmails) || !empty($ccEmails)) {
            $mailable = new ServiceDisconnectAlertMail(
                clientName: $clientName,
                websiteName: $websiteName,
                serviceName: $serviceName,
                integrationType: (string) $integration->integration_type,
                reason: $reason,
                clientUrl: $absoluteClientUrl,
                detectedAt: $detectedAt,
            );

            $subject = $mailable->envelope()->subject;

            try {
                $renderedBody = $mailable->render();
                if (!empty($adminEmails)) {
                    $mailer = Mail::to($adminEmails);
                    if (!empty($ccEmails)) {
                        $mailer->cc($ccEmails);
                    }
                    $mailer->send($mailable);
                } else {
                    Mail::to($ccEmails)->send($mailable);
                }

                EmailLog::create([
                    'sender_id' => Auth::id(),
                    'recipient_email' => $loggedAll,
                    'subject' => $subject,
                    'body' => $renderedBody,
                    'status' => 'sent',
                ]);
            } catch (\Throwable $e) {
                Log::error('Failed to send service disconnect alert email: ' . $e->getMessage());

                EmailLog::create([
                    'sender_id' => Auth::id(),
                    'recipient_email' => $loggedAll,
                    'subject' => $subject,
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]);
            }
        }

        ActivityLog::create([
            'user_id' => Auth::id(),
            'module' => 'integrations',
            'action' => 'service_disconnected_alert',
            'description' => "{$serviceName} disconnected for {$clientName} ({$websiteName}): {$reason}",
            'properties' => [
                'client_id' => $client->id,
                'website_id' => $website->id,
                'integration_id' => $integration->id,
                'integration_type' => $integration->integration_type,
                'admin_email' => $loggedRecipients !== '' ? $loggedRecipients : null,
                'admin_cc_email' => $loggedCc !== '' ? $loggedCc : null,
            ],
            'ip_address' => request()?->ip(),
        ]);

        if ($integration->id) {
            Cache::put(self::cooldownKey($integration->id), true, now()->addHours(self::COOLDOWN_HOURS));
        }
    }

    private static function cooldownKey(int $integrationId): string
    {
        return "service_disconnect_alert_sent:{$integrationId}";
    }
}
