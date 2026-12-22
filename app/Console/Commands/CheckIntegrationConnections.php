<?php

namespace App\Console\Commands;

use App\Modules\CRM\Websites\Models\WebsiteIntegration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CheckIntegrationConnections extends Command
{
    protected $signature = 'integrations:check-connections';
    protected $description = 'Verify connected website integrations and alert admin if any lose access or disconnect';

    private const GOOGLE_TYPES = ['ga4', 'gsc', 'gads', 'gbp', 'youtube'];

    public function handle(): int
    {
        $integrations = WebsiteIntegration::query()
            ->where('status', 'connected')
            ->with('website.client.user')
            ->get();

        $checked = 0;
        $disconnected = 0;

        foreach ($integrations as $integration) {
            if (!$integration->website || !$integration->website->client) {
                continue;
            }

            $checked++;
            $type = strtolower((string) $integration->integration_type);

            if (in_array($type, self::GOOGLE_TYPES, true)) {
                if (!$this->verifyGoogleIntegration($integration)) {
                    $disconnected++;
                }
                continue;
            }

            if ($type === 'local_grid') {
                continue;
            }

            // Non-Google integrations: verify an access token / API key still exists
            $auth = $integration->auth_credentials ?? [];
            $api = $integration->api_credentials ?? [];
            if (empty($auth['access_token']) && empty($api['api_key']) && empty($auth['api_key'])) {
                $integration->markDisconnected('Integration credentials are missing.');
                $disconnected++;
            }
        }

        $this->info("Checked {$checked} connected integrations. Disconnected detected: {$disconnected}.");

        return self::SUCCESS;
    }

    private function verifyGoogleIntegration(WebsiteIntegration $integration): bool
    {
        $auth = $integration->auth_credentials ?? [];
        $api = $integration->api_credentials ?? [];
        $config = $api['web'] ?? $api['installed'] ?? null;

        if (empty($auth['access_token']) || !$config) {
            $integration->markDisconnected('Google OAuth credentials or client configuration missing.');
            return false;
        }

        $createdAt = (int) ($auth['created_at'] ?? 0);
        $expiresIn = (int) ($auth['expires_in'] ?? 3600);

        if (time() < ($createdAt + $expiresIn - 60)) {
            return true;
        }

        if (empty($auth['refresh_token'])) {
            $integration->markDisconnected('Google OAuth access token expired and no refresh token is available.');
            return false;
        }

        try {
            $http = Http::asForm()->timeout(15);
            if (app()->environment('local')) {
                $http = $http->withoutVerifying();
            }

            $response = $http->post('https://oauth2.googleapis.com/token', [
                'refresh_token' => $auth['refresh_token'],
                'client_id' => $config['client_id'],
                'client_secret' => $config['client_secret'],
                'grant_type' => 'refresh_token',
            ]);

            if ($response->successful()) {
                $tokens = $response->json();
                $auth['access_token'] = $tokens['access_token'];
                $auth['expires_in'] = $tokens['expires_in'] ?? 3600;
                $auth['created_at'] = time();

                $integration->update(['auth_credentials' => $auth]);
                return true;
            }

            if (in_array($response->status(), [400, 401], true) || ($response->json('error') === 'invalid_grant')) {
                $errDesc = $response->json('error_description') ?? $response->json('error') ?? 'OAuth token refresh rejected';
                $integration->markDisconnected("Google OAuth access lost ({$errDesc}).");
                return false;
            }
        } catch (\Throwable $e) {
            Log::warning("CheckIntegrationConnections error for integration #{$integration->id}: " . $e->getMessage());
        }

        return true;
    }
}
