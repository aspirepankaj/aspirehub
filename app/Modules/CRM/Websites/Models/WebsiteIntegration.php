<?php

namespace App\Modules\CRM\Websites\Models;

use App\Services\ServiceDisconnectNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class WebsiteIntegration extends Model
{
    protected $table = 'adspv_website_integrations';

    protected static function booted(): void
    {
        static::updated(function (WebsiteIntegration $integration): void {
            if (!$integration->wasChanged('status')) {
                return;
            }

            $previousStatus = $integration->getOriginal('status');

            if ($integration->status === 'connected') {
                if ($integration->id) {
                    ServiceDisconnectNotificationService::clearCooldown($integration->id);
                }
                return;
            }

            if ($previousStatus === 'connected') {
                ServiceDisconnectNotificationService::notify(
                    $integration,
                    'Integration status changed from connected to ' . ($integration->status ?: 'disconnected') . '.'
                );
            }
        });
    }

    /**
     * Mark this integration as disconnected with a specific reason and trigger admin alert.
     */
    public function markDisconnected(string $reason = 'Connection lost or access revoked.'): void
    {
        $wasConnected = $this->status === 'connected';

        ServiceDisconnectNotificationService::notify($this, $reason);

        if ($wasConnected) {
            $this->update(['status' => 'disconnected']);
        }
    }

    protected $fillable = [
        'website_id',
        'integration_type',
        'status',
        'use_test_data',
        'api_credentials',
        'auth_credentials',
        'last_sync_at',
    ];

    protected $casts = [
        'use_test_data' => 'boolean',
        'api_credentials' => 'encrypted:array',
        'auth_credentials' => 'encrypted:array',
        'last_sync_at' => 'datetime',
    ];

    public function getAttribute($key)
    {
        try {
            return parent::getAttribute($key);
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            \Illuminate\Support\Facades\Log::warning("WebsiteIntegration ID " . ($this->id ?? 'new') . " attribute '{$key}' decryption failed: " . $e->getMessage());
            return null;
        }
    }

    public function fromEncryptedString($value)
    {
        try {
            return parent::fromEncryptedString($value);
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            \Illuminate\Support\Facades\Log::warning("WebsiteIntegration ID " . ($this->id ?? 'new') . " decryption failed: " . $e->getMessage());
            return null;
        }
    }

    protected function castAttribute($key, $value)
    {
        try {
            return parent::castAttribute($key, $value);
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            \Illuminate\Support\Facades\Log::warning("WebsiteIntegration ID " . ($this->id ?? 'new') . " castAttribute '{$key}' decryption failed: " . $e->getMessage());
            return null;
        }
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class, 'website_id');
    }

    /**
     * Scope integrations that are either live-connected or enabled for local test JSON data.
     */
    public function scopeEffective(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('status', 'connected')
              ->orWhere('use_test_data', true);
        });
    }

    /**
     * Whether this integration is active via live connection or test data mode.
     */
    public function isEffectivelyConnected(): bool
    {
        return $this->status === 'connected' || (bool) $this->use_test_data;
    }

    /**
     * Whether this integration satisfies property requirements (skipped when using test data).
     */
    public function hasValidPropertyOrTestMode(): bool
    {
        if ($this->use_test_data && $this->status !== 'connected') {
            return true;
        }

        $requiresProperty = in_array($this->integration_type, ['ga4', 'gsc', 'youtube', 'keyword', 'gbp', 'gads', 'linkedin']);
        if (!$requiresProperty) {
            return true;
        }

        $propId = $this->auth_credentials['property_id']
            ?? ($this->api_credentials['organization_id']
            ?? ($this->account_identifier ?? null));

        return !empty($propId);
    }

    /**
     * Resolve the adscljson client and website folder slugs for a client and website.
     */
    public static function resolveFolders($client, $website): array
    {
        $userName = Str::slug(Str::lower($client?->user?->name ?? 'client'));
        $emailParts = explode('@', $client?->user?->email ?? '');
        $emailPrefix = Str::slug(Str::lower($emailParts[0] ?? ''));
        $clientFolder = "{$userName}-{$emailPrefix}";

        $websiteFolder = $website ? Str::slug(Str::lower($website->site_name ?? '')) : '';
        if (empty($websiteFolder) && $website) {
            $websiteFolder = 'site-' . $website->id;
        }

        return [
            'clientFolder' => $clientFolder,
            'websiteFolder' => $websiteFolder,
        ];
    }

    /**
     * Check whether a local adscljson folder exists with at least one JSON file for an integration type.
     */
    public static function hasJsonFolderData(string $clientFolder, string $websiteFolder, string $integrationType): bool
    {
        if (empty($clientFolder) || empty($websiteFolder) || empty($integrationType)) {
            return false;
        }

        $typesToCheck = $integrationType === 'facebook' ? ['facebook', 'meta_ads'] : [$integrationType];

        foreach ($typesToCheck as $type) {
            $dir = storage_path("app/adscljson/{$clientFolder}/{$websiteFolder}/{$type}");
            if (!is_dir($dir)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if ($file->isFile() && strtolower($file->getExtension()) === 'json') {
                    return true;
                }
            }
        }

        return false;
    }
}
