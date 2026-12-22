<?php

namespace App\Services;

use App\Modules\Core\Activity\Models\ActivityLog;
use App\Modules\CRM\ClickUp\Models\ClickUpFolder;
use App\Modules\CRM\Clients\Models\Client;
use App\Modules\CRM\Documents\Models\Document;
use App\Modules\CRM\Maintenance\Models\MaintenanceReport;
use App\Modules\CRM\Websites\Models\Website;
use App\Modules\CRM\Websites\Models\WebsiteIntegration;
use App\Modules\Support\Models\SupportTicket;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class WebsiteDeletionService
{
    private const INTEGRATION_LABELS = [
        'ga4'       => 'Google Analytics (GA4)',
        'gsc'       => 'Google Search Console',
        'gads'      => 'Google Ads',
        'gtm'       => 'Google Tag Manager',
        'gbp'       => 'Google Business Profile',
        'youtube'   => 'YouTube',
        'facebook'  => 'Facebook',
        'instagram' => 'Instagram',
        'meta_ads'  => 'Meta Ads',
        'linkedin'  => 'LinkedIn',
        'keyword'   => 'Keyword.com',
    ];

    /**
     * Collect a full relation inventory for a single website prior to deletion.
     */
    public function inspect(Website $website): array
    {
        return $this->inspectMany(collect([$website]))[$website->id];
    }

    /**
     * Batch-collect relation inventories keyed by website ID to avoid N+1 queries.
     */
    public function inspectMany(Collection $websites): array
    {
        if ($websites->isEmpty()) {
            return [];
        }

        $websiteIds = $websites->pluck('id')->all();

        // Batch-load relations across all websites at once (3 queries total instead of 3*N)
        (new \Illuminate\Database\Eloquent\Collection($websites->all()))
            ->loadMissing(['integrations', 'serviceTypes', 'plans']);

        $reportsBySite = MaintenanceReport::whereIn('website_id', $websiteIds)
            ->latest()
            ->get(['id', 'website_id', 'maintenance_month', 'status', 'health_score'])
            ->groupBy('website_id');

        $attachmentsBySite = DB::table('adspv_maintenance_report_attachments as att')
            ->join('adspv_maintenance_reports as rep', 'rep.id', '=', 'att.report_id')
            ->whereIn('rep.website_id', $websiteIds)
            ->select('rep.website_id', DB::raw('COUNT(*) as total'))
            ->groupBy('rep.website_id')
            ->pluck('total', 'website_id');

        $ticketsBySite = SupportTicket::whereIn('website_id', $websiteIds)
            ->latest()
            ->get(['id', 'website_id', 'ticket_number', 'subject', 'status'])
            ->groupBy('website_id');

        $documentsBySite = Document::whereIn('website_id', $websiteIds)
            ->latest()
            ->get(['id', 'website_id', 'title', 'resource_type', 'file_name'])
            ->groupBy('website_id');

        $foldersBySite = ClickUpFolder::whereIn('website_id', $websiteIds)
            ->orderBy('name')
            ->get(['id', 'website_id', 'name', 'task_count'])
            ->groupBy('website_id');

        $logsCountBySite = ActivityLog::where('loggable_type', Website::class)
            ->whereIn('loggable_id', $websiteIds)
            ->select('loggable_id', DB::raw('COUNT(*) as total'))
            ->groupBy('loggable_id')
            ->pluck('total', 'loggable_id');

        $summaries = [];

        foreach ($websites as $website) {
            $siteId = $website->id;

            $integrations = $website->integrations->map(function (WebsiteIntegration $integration) {
                $type = (string) $integration->integration_type;
                $auth = is_array($integration->auth_credentials) ? $integration->auth_credentials : [];
                $api  = is_array($integration->api_credentials) ? $integration->api_credentials : [];

                $identifier = $auth['property_id']
                    ?? $api['property_id']
                    ?? $api['organization_id']
                    ?? $api['account_id']
                    ?? $auth['account_name']
                    ?? null;

                return [
                    'id'            => $integration->id,
                    'type'          => $type,
                    'label'         => self::INTEGRATION_LABELS[$type] ?? strtoupper($type),
                    'status'        => (string) ($integration->status ?? 'disconnected'),
                    'use_test_data' => (bool) $integration->use_test_data,
                    'identifier'    => $identifier,
                ];
            })->values()->all();

            $siteReports = $reportsBySite->get($siteId, collect());
            $reportsItems = $siteReports->take(8)->map(fn (MaintenanceReport $report) => [
                'id'           => $report->id,
                'month'        => $report->maintenance_month,
                'status'       => $report->status,
                'health_score' => $report->health_score,
            ])->values()->all();

            $siteTickets = $ticketsBySite->get($siteId, collect());
            $ticketsItems = $siteTickets->take(8)->map(fn (SupportTicket $ticket) => [
                'id'            => $ticket->id,
                'ticket_number' => $ticket->ticket_number,
                'subject'       => $ticket->subject,
                'status'        => $ticket->status,
            ])->values()->all();

            $siteDocs = $documentsBySite->get($siteId, collect());
            $documentsItems = $siteDocs->take(8)->map(fn (Document $doc) => [
                'id'            => $doc->id,
                'title'         => $doc->title,
                'resource_type' => $doc->resource_type ?: 'file',
                'file_name'     => $doc->file_name,
            ])->values()->all();

            $siteFolders = $foldersBySite->get($siteId, collect());
            $foldersItems = $siteFolders->take(8)->map(fn (ClickUpFolder $folder) => [
                'id'         => $folder->id,
                'name'       => $folder->name,
                'task_count' => (int) $folder->task_count,
            ])->values()->all();

            $serviceTypes = $website->serviceTypes->pluck('name')->values()->all();
            $plans        = $website->plans->pluck('name')->values()->all();
            $logsCount    = (int) ($logsCountBySite[$siteId] ?? 0);

            $summaries[$siteId] = [
                'id'                    => $siteId,
                'code'                  => 'ADSWS-' . $siteId,
                'site_name'             => $website->site_name,
                'url'                   => $website->url,
                'status'                => $website->status,
                'has_image'             => !empty($website->image),
                'integrations'          => ['count' => count($integrations), 'items' => $integrations],
                'maintenance_reports'   => [
                    'count'            => $siteReports->count(),
                    'attachment_count' => (int) ($attachmentsBySite[$siteId] ?? 0),
                    'items'            => $reportsItems,
                ],
                'support_tickets'       => ['count' => $siteTickets->count(), 'items' => $ticketsItems],
                'documents'             => ['count' => $siteDocs->count(), 'items' => $documentsItems],
                'clickup_folders'       => ['count' => $siteFolders->count(), 'items' => $foldersItems],
                'service_types'         => ['count' => count($serviceTypes), 'names' => $serviceTypes],
                'plans'                 => ['count' => count($plans), 'names' => $plans],
                'activity_logs_count'   => $logsCount,
            ];
        }

        return $summaries;
    }

    /**
     * Permanently delete a website and delete or detach selected related records inside a transaction.
     */
    public function permanentlyDelete(Website $website, array $options, ?int $actorUserId = null): array
    {
        $deleteReports   = (bool) ($options['delete_maintenance_reports'] ?? false);
        $deleteTickets   = (bool) ($options['delete_support_tickets'] ?? false);
        $deleteDocuments = (bool) ($options['delete_documents'] ?? false);
        $deleteClickUp   = (bool) ($options['delete_clickup_folders'] ?? false);

        $filesToDelete   = [];
        $snapshotDirPath = null;
        $summary         = [];

        DB::transaction(function () use (
            $website,
            $deleteReports,
            $deleteTickets,
            $deleteDocuments,
            $deleteClickUp,
            $actorUserId,
            &$filesToDelete,
            &$snapshotDirPath,
            &$summary
        ) {
            $site = Website::with(['integrations', 'serviceTypes', 'plans', 'client.user'])
                ->lockForUpdate()
                ->findOrFail($website->id);

            $siteId   = $site->id;
            $siteCode = 'ADSWS-' . $siteId;
            $siteName = $site->site_name;
            $siteUrl  = $site->url;
            $clientId = $site->client_id;

            if (!empty($site->image)) {
                $filesToDelete[] = $site->image;
            }

            if ($site->client) {
                $folders = WebsiteIntegration::resolveFolders($site->client, $site);
                $candidateDir = storage_path("app/adscljson/{$folders['clientFolder']}/{$folders['websiteFolder']}");
                if (is_dir($candidateDir)) {
                    $snapshotDirPath = $candidateDir;
                }
            }

            $deletedRelations   = [];
            $preservedRelations = [];

            // 1. Integrations belong strictly to a website_id and are always removed with the site
            $integrationTypes = $site->integrations->pluck('integration_type')->values()->all();
            $integrationsCount = WebsiteIntegration::where('website_id', $siteId)->delete();
            if ($integrationsCount > 0) {
                $deletedRelations['integrations'] = [
                    'count' => $integrationsCount,
                    'types' => $integrationTypes,
                ];
            }

            // 2. Maintenance Reports
            if ($deleteReports) {
                $reports = MaintenanceReport::with('attachments')->where('website_id', $siteId)->get();
                foreach ($reports as $report) {
                    foreach ($report->attachments as $att) {
                        if (!empty($att->file_path)) {
                            $filesToDelete[] = $att->file_path;
                        }
                    }
                    $report->deleteQuietly();
                }
                if ($reports->isNotEmpty()) {
                    $deletedRelations['maintenance_reports'] = $reports->count();
                }
            } else {
                $preservedCount = MaintenanceReport::where('website_id', $siteId)->update(['website_id' => null]);
                if ($preservedCount > 0) {
                    $preservedRelations['maintenance_reports'] = $preservedCount;
                }
            }

            // 3. Support Tickets
            if ($deleteTickets) {
                $tickets = SupportTicket::with('messages')->where('website_id', $siteId)->get();
                foreach ($tickets as $ticket) {
                    foreach ($ticket->messages as $msg) {
                        if (is_array($msg->attachments)) {
                            foreach ($msg->attachments as $att) {
                                $path = is_array($att) ? ($att['path'] ?? null) : (is_string($att) ? $att : null);
                                if (!empty($path)) {
                                    $filesToDelete[] = $path;
                                }
                            }
                        }
                    }
                    $ticket->deleteQuietly();
                }
                if ($tickets->isNotEmpty()) {
                    $deletedRelations['support_tickets'] = $tickets->count();
                }
            } else {
                $preservedCount = SupportTicket::where('website_id', $siteId)->update(['website_id' => null]);
                if ($preservedCount > 0) {
                    $preservedRelations['support_tickets'] = $preservedCount;
                }
            }

            // 4. Documents
            if ($deleteDocuments) {
                $documents = Document::where('website_id', $siteId)->get();
                foreach ($documents as $doc) {
                    if ($doc->resource_type !== 'link' && !empty($doc->file_path)) {
                        $filesToDelete[] = $doc->file_path;
                    }
                    $doc->deleteQuietly();
                }
                if ($documents->isNotEmpty()) {
                    $deletedRelations['documents'] = $documents->count();
                }
            } else {
                $preservedCount = Document::where('website_id', $siteId)->update(['website_id' => null]);
                if ($preservedCount > 0) {
                    $preservedRelations['documents'] = $preservedCount;
                }
            }

            // 5. ClickUp Folder mappings
            if ($deleteClickUp) {
                $deletedFolders = ClickUpFolder::where('website_id', $siteId)->delete();
                if ($deletedFolders > 0) {
                    $deletedRelations['clickup_folders'] = $deletedFolders;
                }
            } else {
                $preservedFolders = ClickUpFolder::where('website_id', $siteId)->update(['website_id' => null]);
                if ($preservedFolders > 0) {
                    $preservedRelations['clickup_folders'] = $preservedFolders;
                }
            }

            // 6. Pivot associations (Service Types & Plans)
            $serviceTypeNames = $site->serviceTypes->pluck('name')->values()->all();
            $planNames        = $site->plans->pluck('name')->values()->all();
            $site->serviceTypes()->detach();
            $site->plans()->detach();

            if (!empty($serviceTypeNames)) {
                $deletedRelations['service_type_links'] = $serviceTypeNames;
            }
            if (!empty($planNames)) {
                $deletedRelations['plan_links'] = $planNames;
            }

            // 7. Delete website record quietly and write a single comprehensive ActivityLog entry
            $site->deleteQuietly();

            $userName = auth()->user()?->name ?? 'Admin';
            $removedSummary   = $this->formatSummaryParts($deletedRelations, 'none');
            $preservedSummary = $this->formatSummaryParts($preservedRelations, 'none');

            ActivityLog::create([
                'user_id'       => $actorUserId ?? auth()->id(),
                'action'        => 'deleted',
                'loggable_type' => Client::class,
                'loggable_id'   => $clientId,
                'description'   => "{$userName} permanently deleted website '{$siteName}' ({$siteCode}) — Removed: {$removedSummary}; Preserved: {$preservedSummary}.",
                'meta'          => [
                    'event'               => 'website_permanently_deleted',
                    'website_id'          => $siteId,
                    'website_code'        => $siteCode,
                    'site_name'           => $siteName,
                    'url'                 => $siteUrl,
                    'client_id'           => $clientId,
                    'deleted_relations'   => $deletedRelations,
                    'preserved_relations' => $preservedRelations,
                    'ip'                  => request()?->ip(),
                    'agent'               => request()?->userAgent(),
                ],
            ]);

            $summary = [
                'website_id'          => $siteId,
                'website_code'        => $siteCode,
                'site_name'           => $siteName,
                'deleted_relations'   => $deletedRelations,
                'preserved_relations' => $preservedRelations,
            ];
        });

        // Clean up local files & cached metrics only after transaction commit
        foreach (array_unique($filesToDelete) as $path) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        if ($snapshotDirPath && File::isDirectory($snapshotDirPath)) {
            File::deleteDirectory($snapshotDirPath);
        }

        Cache::forget('crm_stats_total_websites');
        Cache::forget('crm_stats_active_websites');
        Cache::forget('crm_stats_inactive_websites');

        return $summary;
    }

    private function formatSummaryParts(array $relations, string $emptyFallback): string
    {
        if (empty($relations)) {
            return $emptyFallback;
        }

        $parts = [];
        foreach ($relations as $key => $val) {
            $label = str_replace('_', ' ', ucfirst((string) $key));
            if (is_array($val)) {
                if (isset($val['count'])) {
                    $parts[] = "{$label} ({$val['count']})";
                } else {
                    $parts[] = "{$label} (" . count($val) . ')';
                }
            } else {
                $parts[] = "{$label} ({$val})";
            }
        }

        return implode(', ', $parts);
    }
}
