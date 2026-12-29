<?php

namespace App\Modules\Client\Dashboard\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use App\Modules\CRM\Clients\Models\Client;
use App\Modules\CRM\Websites\Models\Website;
use App\Modules\CRM\Websites\Models\WebsiteIntegration;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

use App\Services\MultiSiteReportAggregator;
use App\Traits\LoadsMarketingReports;

#[Layout('layouts.client-portal')]
class ClientMarketingReports extends Component
{
    use LoadsMarketingReports;

    public ?int $selectedWebsiteId = null;
    public ?int $websiteId = null;
    public array $selectedWebsiteIds = [];
    protected array $connectedWebsitesForActiveIntegration = [];
    public array $selectedSocialPlatforms = [];
    protected array $socialWebsites = [];
    protected array $socialReportsData = [];

    public ?string $activeReportIntegrationId = 'overview';
    public ?string $activeReportPropertyId = null;
    
    // Loaded reports (protected so Livewire does NOT serialize 500KB+ JSON state across requests)
    protected array $activeReportData = [];
    protected array $ga4Data = [];
    protected array $gscData = [];
    protected array $youtubeData = [];
    protected array $keywordData = [];
    protected array $gtmData = [];
    protected array $gbpData = [];
    protected array $gadsData = [];
    protected array $facebookData = [];
    protected array $instagramData = [];
    protected array $metaAdsData = [];
    protected array $linkedinData = [];
    
    // Comparison reports
    protected array $compareGa4Data = [];
    protected array $compareGscData = [];
    protected array $compareYoutubeData = [];
    protected array $compareKeywordData = [];
    protected array $compareGbpData = [];
    protected array $compareGadsData = [];
    protected array $compareFacebookData = [];
    protected array $compareInstagramData = [];
    protected array $compareMetaAdsData = [];
    
    // Dropdown list holders (protected to avoid bloating Livewire snapshot state)
    protected $websites = [];
    protected $integrations = [];
    
    // Legacy / active month properties
    public string $selectedMonth = '';
    public string $compareMonth = '';
    public array $availableMonths = [];

    public ?int $clientId = null;
    public bool $isEmbedded = false;

    public function boot(): void
    {
        $this->ensureWebsitesLoaded();
    }

    protected function ensureWebsitesLoaded(): void
    {
        if (empty($this->websites)) {
            if ($this->clientId) {
                $client = Client::find($this->clientId);
            } else {
                $client = Client::where('user_id', Auth::id())->first();
            }

            if ($client) {
                $this->websites = Website::where('client_id', $client->id)
                    ->where('status', 'active')
                    ->orderBy('site_name')
                    ->get();
            } else {
                $this->websites = collect();
            }
        }
    }

    public function mount($clientId = null, $isEmbedded = false)
    {
        $this->isEmbedded = $isEmbedded;
        $this->clientId = $clientId;
        $this->initDateRange();
        $this->ensureWebsitesLoaded();

        if ($this->clientId) {
            $client = Client::find($this->clientId);
        } else {
            $client = Client::where('user_id', Auth::id())->first();
        }

        if (!$client) {
            return;
        }

        $this->websites = Website::where('client_id', $client->id)
            ->where('status', 'active')
            ->orderBy('site_name')
            ->get();

        if ($this->websites->isNotEmpty()) {
            $this->selectedWebsiteId = Website::resolveDefaultWebsiteId($this->websites);
            $this->websiteId = $this->selectedWebsiteId;
            
            $tab = request()->query('tab');
            // When embedded in admin/staff detail page, '?tab=marketing' is the parent page tab, not the integration report tab!
            if ($tab && $tab !== 'marketing') {
                $this->activeReportIntegrationId = $tab;
            } else {
                $this->activeReportIntegrationId = 'overview'; // Default to overview dashboard
            }

            $this->loadIntegrationsAndMonths();
        }
    }

    public function updatedSelectedWebsiteId()
    {
        $this->websiteId = $this->selectedWebsiteId;
        $this->selectedWebsiteIds = $this->selectedWebsiteId ? [(int) $this->selectedWebsiteId] : [];
        $this->loadIntegrationsAndMonths();
    }

    public function updatedActiveReportIntegrationId()
    {
        $this->syncSelectedWebsitesForActiveIntegration();
        $this->updateActivePropertyId();
        $this->loadReportData();
    }

    public function toggleWebsiteSelection(int $websiteId): void
    {
        $connected = $this->resolveConnectedWebsitesForIntegration((string) $this->activeReportIntegrationId);
        $connectedIds = collect($connected)->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (!in_array($websiteId, $connectedIds, true)) {
            return;
        }

        $current = array_values(array_intersect(array_map('intval', $this->selectedWebsiteIds), $connectedIds));
        if (in_array($websiteId, $current, true)) {
            if (count($current) <= 1) {
                return;
            }
            $current = array_values(array_diff($current, [$websiteId]));
        } else {
            $current[] = $websiteId;
        }

        $this->selectedWebsiteIds = $current;
        $this->loadReportData();
    }

    public function selectAllConnectedWebsites(): void
    {
        $connected = $this->resolveConnectedWebsitesForIntegration((string) $this->activeReportIntegrationId);
        $connectedIds = collect($connected)->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (empty($connectedIds)) {
            return;
        }

        $current = array_values(array_intersect(array_map('intval', $this->selectedWebsiteIds), $connectedIds));
        if (count($current) === count($connectedIds)) {
            $this->selectedWebsiteIds = [$connectedIds[0]];
        } else {
            $this->selectedWebsiteIds = $connectedIds;
        }

        $this->loadReportData();
    }

    protected function resolveSocialWebsites(): array
    {
        $this->ensureWebsitesLoaded();
        $sites = collect($this->websites);
        if ($sites->isEmpty()) {
            return [];
        }

        $matchingSiteIds = WebsiteIntegration::whereIn('website_id', $sites->pluck('id'))
            ->whereIn('integration_type', ['facebook', 'instagram', 'linkedin', 'youtube'])
            ->effective()
            ->get()
            ->filter(fn ($item) => $item->hasValidPropertyOrTestMode())
            ->pluck('website_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->all();

        return $sites->filter(fn ($site) => in_array((int) $site->id, $matchingSiteIds, true))
            ->values()
            ->all();
    }

    protected function getAvailableSocialPlatforms(): array
    {
        if (empty($this->integrations) && $this->selectedWebsiteId) {
            $this->loadIntegrationsForWebsite((int) $this->selectedWebsiteId);
        }
        $platforms = [];
        foreach (['facebook', 'instagram', 'linkedin', 'youtube'] as $plat) {
            if (isset($this->integrations[$plat])) {
                $platforms[] = $plat;
            }
        }
        return $platforms;
    }

    protected function syncSocialWebsiteAndPlatforms(): void
    {
        $this->socialWebsites = $this->resolveSocialWebsites();
        if ($this->activeReportIntegrationId !== 'social') {
            return;
        }

        $socialSiteIds = collect($this->socialWebsites)->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (!empty($socialSiteIds) && !in_array((int) $this->selectedWebsiteId, $socialSiteIds, true)) {
            $this->selectedWebsiteId = $socialSiteIds[0];
            $this->websiteId = $this->selectedWebsiteId;
            $this->loadIntegrationsForWebsite((int) $this->selectedWebsiteId);
        }

        $available = $this->getAvailableSocialPlatforms();
        $validSelected = array_values(array_intersect($this->selectedSocialPlatforms, $available));
        if (empty($validSelected)) {
            $firstConnected = null;
            foreach ($available as $plat) {
                if (isset($this->integrations[$plat])) {
                    $firstConnected = $plat;
                    break;
                }
            }
            $this->selectedSocialPlatforms = [$firstConnected ?? $available[0]];
        } else {
            $this->selectedSocialPlatforms = $validSelected;
        }
    }

    public function toggleSocialPlatform(string $platform): void
    {
        $available = $this->getAvailableSocialPlatforms();
        if (!in_array($platform, $available, true)) {
            return;
        }

        if (in_array($platform, $this->selectedSocialPlatforms, true)) {
            if (count($this->selectedSocialPlatforms) <= 1) {
                return;
            }
            $this->selectedSocialPlatforms = array_values(array_diff($this->selectedSocialPlatforms, [$platform]));
        } else {
            $this->selectedSocialPlatforms[] = $platform;
        }

        $this->loadReportData();
    }

    public function selectAllSocialPlatforms(): void
    {
        $available = $this->getAvailableSocialPlatforms();
        if (empty($available)) {
            return;
        }

        if (count($this->selectedSocialPlatforms) === count($available)) {
            $firstConnected = null;
            foreach ($available as $plat) {
                if (isset($this->integrations[$plat])) {
                    $firstConnected = $plat;
                    break;
                }
            }
            $this->selectedSocialPlatforms = [$firstConnected ?? $available[0]];
        } else {
            $this->selectedSocialPlatforms = $available;
        }

        $this->loadReportData();
    }

    protected function resolveConnectedWebsitesForIntegration(string $integrationType): array
    {
        if (in_array($integrationType, ['overview', 'seo', 'social', 'local_grid', ''], true)) {
            return [];
        }

        $this->ensureWebsitesLoaded();
        $sites = collect($this->websites);
        if ($sites->isEmpty()) {
            return [];
        }

        $typesToCheck = in_array($integrationType, ['instagram', 'meta_ads'], true)
            ? [$integrationType, 'facebook']
            : [$integrationType];

        $matchingSiteIds = WebsiteIntegration::whereIn('website_id', $sites->pluck('id'))
            ->whereIn('integration_type', $typesToCheck)
            ->effective()
            ->get()
            ->filter(fn ($item) => $item->hasValidPropertyOrTestMode())
            ->pluck('website_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->all();

        return $sites->filter(fn ($site) => in_array((int) $site->id, $matchingSiteIds, true))
            ->values()
            ->all();
    }

    protected function syncSelectedWebsitesForActiveIntegration(): void
    {
        $tab = (string) $this->activeReportIntegrationId;
        $connected = $this->resolveConnectedWebsitesForIntegration($tab);
        $this->connectedWebsitesForActiveIntegration = $connected;

        $connectedIds = collect($connected)->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (empty($connectedIds)) {
            $this->selectedWebsiteIds = $this->selectedWebsiteId ? [(int) $this->selectedWebsiteId] : [];
            return;
        }

        $existing = array_values(array_intersect(array_map('intval', $this->selectedWebsiteIds), $connectedIds));
        if (empty($existing)) {
            $this->selectedWebsiteIds = [$connectedIds[0]];
        } else {
            $this->selectedWebsiteIds = $existing;
        }
    }

    public function updatedDateFrom()
    {
        $this->loadReportData();
    }

    public function updatedDateTo()
    {
        $this->loadReportData();
    }

    public function updatedCompareDateFrom()
    {
        $this->loadReportData();
    }

    public function updatedCompareDateTo()
    {
        $this->loadReportData();
    }

    public function updatedCompareFormat()
    {
        // triggers re-render automatically
    }

    protected function updateActivePropertyId(): void
    {
        if ($this->activeReportIntegrationId !== 'overview' && isset($this->integrations[$this->activeReportIntegrationId])) {
            $int = $this->integrations[$this->activeReportIntegrationId];
            $this->activeReportPropertyId = $int['auth_credentials']['property_id'] ?? ($int['api_credentials']['organization_id'] ?? ($int['account_identifier'] ?? null));
        } else {
            $this->activeReportPropertyId = null;
        }
    }

    protected function loadIntegrationsAndMonths()
    {
        if (!$this->selectedWebsiteId) {
            return;
        }

        $integrationsCollection = WebsiteIntegration::where('website_id', $this->selectedWebsiteId)
            ->effective()
            ->get()
            ->filter(fn($item) => $item->hasValidPropertyOrTestMode())
            ->keyBy('integration_type')
            ->toArray();

        // If Facebook is connected, automatically make Instagram and Meta Ads available
        if (isset($integrationsCollection['facebook'])) {
            $fbInt = $integrationsCollection['facebook'];
            if (!isset($integrationsCollection['instagram'])) {
                $integrationsCollection['instagram'] = [
                    'id' => $fbInt['id'] ?? null,
                    'website_id' => $this->selectedWebsiteId,
                    'integration_type' => 'instagram',
                    'status' => $fbInt['status'] ?? 'connected',
                    'use_test_data' => $fbInt['use_test_data'] ?? false,
                    'api_credentials' => $fbInt['api_credentials'] ?? [],
                    'auth_credentials' => $fbInt['auth_credentials'] ?? [],
                    'account_identifier' => 'Instagram Business',
                ];
            }
            $integrationsCollection['meta_ads'] = [
                'id' => $fbInt['id'] ?? null,
                'website_id' => $this->selectedWebsiteId,
                'integration_type' => 'meta_ads',
                'status' => 'connected',
                'api_credentials' => $fbInt['api_credentials'] ?? [],
                'auth_credentials' => $fbInt['auth_credentials'] ?? [],
                'account_identifier' => 'Meta Marketing API',
            ];
        }

        $this->integrations = $integrationsCollection;

        // Custom Alphabetical Order by visible Label (A to Z):
        $alphabeticalOrder = ['gads', 'ga4', 'gbp', 'instagram', 'keyword', 'linkedin', 'local_grid', 'facebook', 'meta_ads', 'gsc', 'gtm', 'youtube'];
        
        $orderedIntegrations = [];
        foreach ($alphabeticalOrder as $key) {
            if (isset($this->integrations[$key])) {
                $orderedIntegrations[$key] = $this->integrations[$key];
            }
        }
        // Include any remaining integrations that weren't in the list
        foreach ($this->integrations as $key => $val) {
            if (!isset($orderedIntegrations[$key])) {
                $orderedIntegrations[$key] = $val;
            }
        }
        $this->integrations = $orderedIntegrations;

        $requestedTab = request()->query('tab');
        if ($requestedTab === 'marketing') {
            $requestedTab = null;
        }
        $requestedTab = $requestedTab ?: $this->activeReportIntegrationId;
        if (in_array($requestedTab, ['overview', 'seo', 'social'])) {
            $this->activeReportIntegrationId = $requestedTab;
        } elseif ($requestedTab && (isset($this->integrations[$requestedTab]) || !empty($this->resolveConnectedWebsitesForIntegration($requestedTab)))) {
            $this->activeReportIntegrationId = $requestedTab;
        } elseif (in_array($requestedTab, ['meta_ads', 'gads', 'ga4', 'gsc', 'gbp', 'youtube', 'keyword', 'facebook', 'instagram', 'linkedin', 'local_grid'], true)) {
            $this->activeReportIntegrationId = $requestedTab;
        } else {
            $this->activeReportIntegrationId = 'overview';
        }

        $this->syncSelectedWebsitesForActiveIntegration();
        $this->syncSocialWebsiteAndPlatforms();
        $this->updateActivePropertyId();
        $this->loadReportData();
    }

    protected function loadIntegrationsForWebsite(int $websiteId): void
    {
        $rawIntegrations = WebsiteIntegration::where('website_id', $websiteId)
            ->effective()
            ->get()
            ->filter(fn($item) => $item->hasValidPropertyOrTestMode())
            ->keyBy('integration_type');

        $integrationsCollection = $rawIntegrations->toArray();
        if (isset($integrationsCollection['facebook'])) {
            $fbInt = $integrationsCollection['facebook'];
            if (!isset($integrationsCollection['instagram'])) {
                $integrationsCollection['instagram'] = [
                    'integration_type' => 'instagram',
                    'status' => $fbInt['status'] ?? 'connected',
                    'use_test_data' => $fbInt['use_test_data'] ?? false,
                    'api_credentials' => $fbInt['api_credentials'] ?? [],
                    'auth_credentials' => $fbInt['auth_credentials'] ?? [],
                    'account_identifier' => $fbInt['auth_credentials']['instagram_username'] ?? 'Instagram Business',
                ];
            }
            if (!isset($integrationsCollection['meta_ads'])) {
                $integrationsCollection['meta_ads'] = [
                    'integration_type' => 'meta_ads',
                    'status' => $fbInt['status'] ?? 'connected',
                    'use_test_data' => $fbInt['use_test_data'] ?? false,
                    'api_credentials' => $fbInt['api_credentials'] ?? [],
                    'auth_credentials' => $fbInt['auth_credentials'] ?? [],
                    'account_identifier' => 'Meta Marketing API',
                ];
            }
        }
        $this->integrations = $integrationsCollection;
    }

    public function loadReportData(): void
    {
        $this->activeReportData = [];
        $this->ga4Data = [];
        $this->gscData = [];
        $this->youtubeData = [];
        $this->keywordData = [];
        $this->gtmData = [];
        $this->gbpData = [];
        $this->gadsData = [];
        $this->facebookData = [];
        $this->instagramData = [];
        $this->metaAdsData = [];
        $this->linkedinData = [];

        if (!$this->selectedWebsiteId) {
            return;
        }

        try {
            if ($this->clientId) {
                $clientDetails = Client::find($this->clientId);
            } else {
                $clientDetails = Client::where('user_id', Auth::id())->first();
            }
            $website = Website::findOrFail($this->selectedWebsiteId);

            if (!$clientDetails || !$website) {
                return;
            }

            $userName = Str::slug(Str::lower($clientDetails->user->name ?? 'client'));
            $emailParts = explode('@', $clientDetails->user->email ?? '');
            $emailPrefix = Str::slug(Str::lower($emailParts[0] ?? ''));
            $clientFolder = "{$userName}-{$emailPrefix}";

            $websiteFolder = Str::slug(Str::lower($website->site_name));
            if (empty($websiteFolder)) {
                $websiteFolder = 'site-' . $website->id;
            }

            // Optimize loading:
            // 1. If a specific tab is clicked, ONLY load that tab's data and completely skip all other integrations.
            // 2. If overview/seo/social is active, only load the relevant connected integrations.
            if (in_array($this->activeReportIntegrationId, ['overview', 'seo'])) {
                $connected = array_keys($this->integrations);

                $allowedIntegrations = match($this->activeReportIntegrationId) {
                    'seo' => ['gsc', 'keyword', 'local_grid'],
                    default => $connected,
                };
                
                if (in_array('ga4', $allowedIntegrations) && in_array('ga4', $connected)) {
                    $this->ga4Data = $this->loadIntegrationOverviewSummary($clientFolder, $websiteFolder, 'ga4', $this->dateFrom, $this->dateTo);
                }
                if (in_array('gsc', $allowedIntegrations) && in_array('gsc', $connected)) {
                    $this->gscData = $this->loadIntegrationOverviewSummary($clientFolder, $websiteFolder, 'gsc', $this->dateFrom, $this->dateTo);
                }
                if (in_array('youtube', $allowedIntegrations) && in_array('youtube', $connected)) {
                    $this->youtubeData = $this->loadIntegrationOverviewSummary($clientFolder, $websiteFolder, 'youtube', $this->dateFrom, $this->dateTo);
                }
                if (in_array('keyword', $allowedIntegrations) && in_array('keyword', $connected)) {
                    $this->keywordData = $this->loadIntegrationOverviewSummary($clientFolder, $websiteFolder, 'keyword', $this->dateFrom, $this->dateTo);
                }
                if (in_array('gbp', $allowedIntegrations) && in_array('gbp', $connected)) {
                    $this->gbpData = $this->loadIntegrationOverviewSummary($clientFolder, $websiteFolder, 'gbp', $this->dateFrom, $this->dateTo);
                }
                if (in_array('gads', $allowedIntegrations) && in_array('gads', $connected)) {
                    $this->gadsData = $this->loadIntegrationOverviewSummary($clientFolder, $websiteFolder, 'gads', $this->dateFrom, $this->dateTo);
                }
                if (in_array('facebook', $allowedIntegrations) && in_array('facebook', $connected)) {
                    $this->facebookData = $this->loadIntegrationOverviewSummary($clientFolder, $websiteFolder, 'facebook', $this->dateFrom, $this->dateTo);
                }
                if (in_array('instagram', $allowedIntegrations) && in_array('instagram', $connected)) {
                    $this->instagramData = $this->loadIntegrationOverviewSummary($clientFolder, $websiteFolder, 'instagram', $this->dateFrom, $this->dateTo);
                }
                if (in_array('meta_ads', $allowedIntegrations) && in_array('meta_ads', $connected)) {
                    $this->metaAdsData = $this->loadIntegrationOverviewSummary($clientFolder, $websiteFolder, 'meta_ads', $this->dateFrom, $this->dateTo);
                }
                if (in_array('linkedin', $allowedIntegrations) && in_array('linkedin', $connected)) {
                    $this->linkedinData = $this->loadIntegrationOverviewSummary($clientFolder, $websiteFolder, 'linkedin', $this->dateFrom, $this->dateTo);
                }
                if (in_array('gtm', $allowedIntegrations) && in_array('gtm', $connected)) {
                    $this->gtmData = $this->loadIntegrationOverviewSummary($clientFolder, $websiteFolder, 'gtm', $this->dateFrom, $this->dateTo);
                }
                $this->activeReportData = [];
            } elseif ($this->activeReportIntegrationId === 'social') {
                $this->syncSocialWebsiteAndPlatforms();
                $this->socialReportsData = [];
                $hasCompareDates = !empty($this->compareDateFrom) && !empty($this->compareDateTo);

                $activeSite = $this->websites->firstWhere('id', $this->selectedWebsiteId) ?? $website;
                $activeSiteFolder = Str::slug(Str::lower($activeSite->site_name));
                if (empty($activeSiteFolder)) {
                    $activeSiteFolder = 'site-' . $activeSite->id;
                }

                foreach ($this->selectedSocialPlatforms as $plat) {
                    if (!isset($this->integrations[$plat])) {
                        continue;
                    }
                    $payload = $this->loadIntegrationJsonData($clientFolder, $activeSiteFolder, $plat, $this->dateFrom, $this->dateTo, true);
                    if ($hasCompareDates) {
                        $payload['compare_data'] = $this->loadIntegrationJsonData($clientFolder, $activeSiteFolder, $plat, $this->compareDateFrom, $this->compareDateTo, false);
                    }
                    $this->socialReportsData[$plat] = $payload;
                }
                $this->activeReportData = [];
            } else {
                $tab = $this->activeReportIntegrationId;

                // Reset all other integrations data to keep Livewire state lightweight and fast
                $this->ga4Data = [];
                $this->gscData = [];
                $this->youtubeData = [];
                $this->keywordData = [];
                $this->gbpData = [];
                $this->gadsData = [];
                $this->facebookData = [];
                $this->instagramData = [];
                $this->metaAdsData = [];
                $this->linkedinData = [];
                $this->gtmData = [];

                if ($tab === 'local_grid') {
                    $this->activeReportData = [];
                    return;
                }

                $this->syncSelectedWebsitesForActiveIntegration();
                $connectedSites = $this->connectedWebsitesForActiveIntegration;
                $sitesToLoad = [];
                if (!empty($connectedSites) && !empty($this->selectedWebsiteIds)) {
                    $selectedMap = array_flip(array_map('intval', $this->selectedWebsiteIds));
                    foreach ($connectedSites as $cs) {
                        if (isset($selectedMap[(int) $cs->id])) {
                            $sitesToLoad[] = $cs;
                        }
                    }
                }
                if (empty($sitesToLoad)) {
                    $sitesToLoad = [$website];
                }

                $hasCompareDates = !empty($this->compareDateFrom) && !empty($this->compareDateTo);
                $sitePayloads = [];
                foreach ($sitesToLoad as $siteItem) {
                    $siteFolder = Str::slug(Str::lower($siteItem->site_name));
                    if (empty($siteFolder)) {
                        $siteFolder = 'site-' . $siteItem->id;
                    }
                    $payload = $this->loadIntegrationJsonData($clientFolder, $siteFolder, $tab, $this->dateFrom, $this->dateTo, true);
                    if ($hasCompareDates) {
                        $payload['compare_data'] = $this->loadIntegrationJsonData($clientFolder, $siteFolder, $tab, $this->compareDateFrom, $this->compareDateTo, false);
                    }
                    $sitePayloads[] = [
                        'website' => $siteItem,
                        'data' => $payload,
                    ];
                }

                $activeData = count($sitePayloads) > 1
                    ? app(MultiSiteReportAggregator::class)->aggregate($tab, $sitePayloads)
                    : ($sitePayloads[0]['data'] ?? []);

                $this->activeReportData = $activeData;

                if ($tab === 'ga4') $this->ga4Data = $activeData;
                elseif ($tab === 'gsc') $this->gscData = $activeData;
                elseif ($tab === 'youtube') $this->youtubeData = $activeData;
                elseif ($tab === 'keyword') $this->keywordData = $activeData;
                elseif ($tab === 'gbp') $this->gbpData = $activeData;
                elseif ($tab === 'gads') $this->gadsData = $activeData;
                elseif ($tab === 'facebook') $this->facebookData = $activeData;
                elseif ($tab === 'instagram') $this->instagramData = $activeData;
                elseif ($tab === 'meta_ads') $this->metaAdsData = $activeData;
                elseif ($tab === 'linkedin') $this->linkedinData = $activeData;
                elseif ($tab === 'gtm') $this->gtmData = $activeData;
            }
        } catch (\Exception $e) {
            Log::error('Error loading client marketing report JSON: ' . $e->getMessage());
        }
    }

    public function getAvailableReportMonths(): array
    {
        if (!$this->selectedWebsiteId) {
            return [];
        }

        try {
            if ($this->clientId) {
                $clientDetails = Client::find($this->clientId);
            } else {
                $clientDetails = Client::where('user_id', Auth::id())->first();
            }
            $website = Website::findOrFail($this->selectedWebsiteId);

            if (!$clientDetails || !$website) {
                return [];
            }

            $userName = Str::slug(Str::lower($clientDetails->user->name ?? 'client'));
            $emailParts = explode('@', $clientDetails->user->email ?? '');
            $emailPrefix = Str::slug(Str::lower($emailParts[0] ?? ''));
            $clientFolder = "{$userName}-{$emailPrefix}";

            $websiteFolder = Str::slug(Str::lower($website->site_name));
            if (empty($websiteFolder)) {
                $websiteFolder = 'site-' . $website->id;
            }

            // Scan all directories to find all available months
            $options = [];
            $types = ['ga4', 'gsc', 'youtube', 'keyword', 'gtm', 'facebook', 'linkedin'];

            foreach ($types as $typeId) {
                $integrationPath = storage_path("app/adscljson/{$clientFolder}/{$websiteFolder}/{$typeId}");
                if (!file_exists($integrationPath)) {
                    continue;
                }

                $years = array_filter(glob($integrationPath . '/*'), 'is_dir');
                foreach ($years as $yearPath) {
                    $year = basename($yearPath);
                    $files = glob($yearPath . '/*.json');
                    
                    foreach ($files as $filePath) {
                        $monthFile = basename($filePath, '.json');
                        $value = "{$year}-{$monthFile}";
                        $options[$value] = [
                            'value' => $value,
                            'label' => ucfirst($monthFile) . " {$year}"
                        ];
                    }
                }
            }

            $options = array_values($options);

            usort($options, function ($a, $b) {
                $timeA = strtotime(str_replace('-', ' ', $a['value']));
                $timeB = strtotime(str_replace('-', ' ', $b['value']));
                return $timeB <=> $timeA;
            });

            return $options;

        } catch (\Exception $e) {
            return [];
        }
    }

    public function renderCompareDiff($primaryVal, $compareVal, bool $higherIsBetter = true): string
    {
        if (empty($this->compareDateFrom)) {
            return '';
        }

        $p = (float)preg_replace('/[^0-9.-]/', '', (string)$primaryVal);
        $c = (float)preg_replace('/[^0-9.-]/', '', (string)$compareVal);

        if ($c <= 0 && $p <= 0) {
            return '';
        }

        $diff = $p - $c;
        $isPos = $higherIsBetter ? ($diff >= 0) : ($diff <= 0);

        if ($this->compareFormat === 'absolute') {
            $absStr = ($diff > 0 ? '+' : '') . number_format($diff, 1);
            $displayStr = $absStr;
        } else {
            if ($c <= 0) {
                $displayStr = '+100%';
                $isPos = true;
            } else {
                $pct = ($diff / $c) * 100;
                $displayStr = ($pct >= 0 ? '+' : '') . number_format($pct, 1) . '%';
            }
        }

        $badgeClass = $isPos ? 'text-teal-700 bg-teal-50 dark:bg-teal-900/40 dark:text-teal-400' : 'text-rose-600 bg-rose-50 dark:bg-rose-950/40 dark:text-rose-400';
        $icon = $isPos ? '<svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>' : '<svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>';
        $formattedCompare = is_numeric($compareVal) ? number_format((float)$compareVal) : $compareVal;

        return '<div class="mt-2.5 pt-2 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-xs">
            <span class="text-slate-400 dark:text-slate-500 text-[10px] font-medium">vs ' . $formattedCompare . '</span>
            <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-sm text-[10px] font-bold ' . $badgeClass . '">' . $icon . $displayStr . '</span>
        </div>';
    }

    public function selectIntegration(string $typeId)
    {
        if ($this->activeReportIntegrationId === $typeId) {
            return;
        }

        $this->activeReportIntegrationId = $typeId;
        $this->syncSocialWebsiteAndPlatforms();
        $this->updateActivePropertyId();
        
        $this->datePreset = 'last_28';
        $this->dateFrom = \Carbon\Carbon::now()->subDays(28)->format('Y-m-d');
        $this->dateTo = \Carbon\Carbon::now()->subDays(1)->format('Y-m-d');
        
        $this->compareDateFrom = '';
        $this->compareDateTo = '';
        
        session()->forget([
            'marketing_date_from',
            'marketing_date_to',
            'marketing_compare_date_from',
            'marketing_compare_date_to',
            'marketing_date_preset'
        ]);

        if (!$this->isEmbedded) {
            $this->js("
                let u = new URL(window.location.href); 
                if ('{$typeId}' === 'overview') {
                    u.searchParams.delete('tab');
                } else {
                    u.searchParams.set('tab', '{$typeId}');
                }
                u.searchParams.delete('compareDateFrom'); 
                u.searchParams.delete('compareDateTo'); 
                u.searchParams.delete('dateFrom'); 
                u.searchParams.delete('dateTo'); 
                u.searchParams.delete('datePreset'); 
                window.history.replaceState({}, '', u.toString());
            ");
        }

        $this->loadReportData();
    }

    public function render()
    {
        $this->ensureWebsitesLoaded();
        if (empty($this->integrations) && $this->selectedWebsiteId) {
            $this->loadIntegrationsAndMonths();
        }

        // If data hasn't been loaded in this request lifecycle, load it
        if (empty($this->activeReportData) && empty($this->ga4Data) && empty($this->facebookData) && empty($this->metaAdsData) && empty($this->linkedinData) && empty($this->gscData) && empty($this->youtubeData) && empty($this->keywordData) && empty($this->gbpData) && empty($this->gadsData)) {
            $this->loadReportData();
        }

        // Compute overview top statistics matching Client Dashboard
        $stats = [
            'websites' => 0,
            'linked_analytics' => 0,
            'active_services' => 0,
            'last_report_month' => 'No Report',
        ];

        // Determine current effective clientId (from property or authenticated user)
        $effectiveClientId = $this->clientId;
        if (!$effectiveClientId && Auth::check()) {
            $effectiveClientId = DB::table('adspv_clients')
                ->where('user_id', Auth::id())
                ->value('id');
        }

        // If still no clientId, fallback to the owner of the selected website
        if (!$effectiveClientId && $this->selectedWebsiteId) {
            $effectiveClientId = DB::table('adspv_websites')
                ->where('id', $this->selectedWebsiteId)
                ->value('client_id');
        }

        if ($effectiveClientId) {
            // Count ONLY active websites (excluding inactive or deleted)
            $websiteCount = DB::table('adspv_websites')
                ->where('client_id', $effectiveClientId)
                ->where('status', 'active')
                ->count();

            $activeServices = DB::table('adspv_client_plan')
                ->where('client_id', $effectiveClientId)
                ->count();

            // Active websites belonging to this client
            $websiteIds = DB::table('adspv_websites')
                ->where('client_id', $effectiveClientId)
                ->where('status', 'active')
                ->pluck('id');

            $allClientConnectedTypes = WebsiteIntegration::whereIn('website_id', $websiteIds)
                ->effective()
                ->get()
                ->filter(fn($item) => $item->hasValidPropertyOrTestMode())
                ->pluck('integration_type')
                ->unique()
                ->values()
                ->toArray();

            if (in_array('facebook', $allClientConnectedTypes, true)) {
                if (!in_array('instagram', $allClientConnectedTypes, true)) {
                    $allClientConnectedTypes[] = 'instagram';
                }
                if (!in_array('meta_ads', $allClientConnectedTypes, true)) {
                    $allClientConnectedTypes[] = 'meta_ads';
                }
            }

            // Integrations connected to the selected website, or across active websites
            $connectedQuery = DB::table('adspv_website_integrations')
                ->where(function ($q) {
                    $q->where('status', 'connected')
                      ->orWhere('use_test_data', true);
                });

            if ($this->selectedWebsiteId) {
                $connectedQuery->where('website_id', $this->selectedWebsiteId);
            } else {
                $connectedQuery->whereIn('website_id', $websiteIds);
            }

            $connectedTypes = $connectedQuery->pluck('integration_type')
                ->unique()
                ->toArray();

            // If Facebook is connected, Instagram and Meta Ads are also automatically active/available
            if (in_array('facebook', $connectedTypes)) {
                if (!in_array('instagram', $connectedTypes)) {
                    $connectedTypes[] = 'instagram';
                }
                if (!in_array('meta_ads', $connectedTypes)) {
                    $connectedTypes[] = 'meta_ads';
                }
            }

            $lastReport = DB::table('adspv_maintenance_reports')
                ->where(function ($q) use ($effectiveClientId, $websiteIds) {
                    $q->where('client_id', $effectiveClientId);
                    if ($websiteIds->isNotEmpty()) {
                        $q->orWhereIn('website_id', $websiteIds);
                    }
                })
                ->where('status', 'completed')
                ->orderByDesc('maintenance_date')
                ->orderByDesc('id')
                ->first();

            if (!$lastReport) {
                $lastReport = DB::table('adspv_maintenance_reports')
                    ->where(function ($q) use ($effectiveClientId, $websiteIds) {
                        $q->where('client_id', $effectiveClientId);
                        if ($websiteIds->isNotEmpty()) {
                            $q->orWhereIn('website_id', $websiteIds);
                        }
                    })
                    ->orderByDesc('maintenance_date')
                    ->orderByDesc('id')
                    ->first();
            }

            $lastReportMonth = 'No Report';
            if ($lastReport) {
                if (!empty($lastReport->maintenance_month)) {
                    try {
                        $lastReportMonth = \Carbon\Carbon::parse($lastReport->maintenance_month)->format('F Y');
                    } catch (\Throwable $e) {
                        $lastReportMonth = $lastReport->maintenance_month;
                    }
                } elseif (!empty($lastReport->maintenance_date)) {
                    $lastReportMonth = \Carbon\Carbon::parse($lastReport->maintenance_date)->format('F Y');
                } elseif (!empty($lastReport->created_at)) {
                    $lastReportMonth = \Carbon\Carbon::parse($lastReport->created_at)->format('F Y');
                }
            }

            $stats = [
                'websites'          => $websiteCount,
                'active_services'   => $activeServices,
                'linked_analytics'  => $this->activeReportIntegrationId === 'overview' ? count($allClientConnectedTypes) : count($connectedTypes),
                'last_report_month' => $lastReportMonth,
            ];
        }

        // Use separate view for Admin & Staff portal so client design is never mixed/messed up
        $user = Auth::user();
        $isAdminOrStaff = $this->isEmbedded || ($user && ($user->admin || $user->staff));
        $viewName = $isAdminOrStaff
            ? 'modules.client.dashboard.admin-marketing-reports'
            : 'modules.client.dashboard.client-marketing-reports';

        return view($viewName, [
            'isEmbedded' => $this->isEmbedded,
            'clientId' => $this->clientId,
            'websites' => $this->websites,
            'selectedWebsiteIds' => $this->selectedWebsiteIds,
            'connectedWebsitesForActiveIntegration' => $this->connectedWebsitesForActiveIntegration,
            'socialWebsites' => $this->socialWebsites,
            'availableSocialPlatforms' => $this->getAvailableSocialPlatforms(),
            'selectedSocialPlatforms' => $this->selectedSocialPlatforms,
            'socialReportsData' => $this->socialReportsData,
            'allClientConnectedTypes' => $allClientConnectedTypes ?? [],
            'stats' => $stats,
            'integrations' => $this->integrations,
            'activeReportIntegrationId' => $this->activeReportIntegrationId,
            'activeReportPropertyId' => $this->activeReportPropertyId,
            'activeReportData' => $this->activeReportData,
            'dateFrom' => $this->dateFrom,
            'dateTo' => $this->dateTo,
            'compareDateFrom' => $this->compareDateFrom,
            'compareDateTo' => $this->compareDateTo,
            'compareFormat' => $this->compareFormat,
            'ga4Data' => $this->ga4Data,
            'gscData' => $this->gscData,
            'youtubeData' => $this->youtubeData,
            'keywordData' => $this->keywordData,
            'gtmData' => $this->gtmData,
            'gbpData' => $this->gbpData,
            'gadsData' => $this->gadsData,
            'facebookData' => $this->facebookData,
            'instagramData' => $this->instagramData,
            'metaAdsData' => $this->metaAdsData,
            'linkedinData' => $this->linkedinData,
        ])->layoutData(['title' => 'Marketing Reports']);
    }
}

