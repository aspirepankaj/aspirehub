<?php

namespace App\Modules\CRM\Maintenance\Livewire;

use App\Modules\CRM\Maintenance\Models\MaintenanceReport;
use App\Modules\CRM\Clients\Models\Client;
use App\Modules\CRM\Websites\Models\Website;
use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;

#[Layout('layouts.admin')]
class ManageMaintenanceReports extends Component
{
    use WithPagination;

    // Filters
    public string $search = '';
    public string $clientFilter = '';
    public string $websiteFilter = '';
    public string $statusFilter = '';
    public string $tagFilter = '';
    public string $developerFilter = '';
    public string $monthFilter = '';
    public string $sendFilter = '';
    public int $perPage = 20;

    public function updatingPerPage(): void { $this->resetPage(); }
    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingClientFilter(): void
    {
        $this->websiteFilter = '';
        $this->resetPage();
    }
    public function updatingWebsiteFilter(): void { $this->resetPage(); }
    public function updatingStatusFilter(): void { $this->resetPage(); }
    public function updatingTagFilter(): void { $this->resetPage(); }
    public function updatingDeveloperFilter(): void { $this->resetPage(); }
    public function updatingMonthFilter(): void { $this->resetPage(); }
    public function updatingSendFilter(): void { $this->resetPage(); }
    public function updatingPage($page): void { $this->dispatch('scroll-to-top'); }

    public function clearFilters(): void
    {
        $this->reset([
            'search', 'clientFilter', 'websiteFilter', 'statusFilter', 'tagFilter', 'developerFilter', 'monthFilter', 'sendFilter'
        ]);
        $this->resetPage();
    }

    public function deleteReport(int $id): void
    {
        $report = MaintenanceReport::findOrFail($id);
        $report->delete();
        session()->flash('success', 'Maintenance report deleted successfully!');
    }

    public function emailReport(int $id): void
    {
        $report = MaintenanceReport::with(['client.user', 'website'])->findOrFail($id);

        if (!$report->client || !$report->client->user || !$report->client->user->email) {
            session()->flash('error', 'Client email not found. Cannot send report.');
            return;
        }

        try {
            \Illuminate\Support\Facades\Mail::to($report->client->user->email)
                ->send(new \App\Mail\MaintenanceReportMail($report));

            $report->update(['last_sent_at' => now()]);

            \App\Modules\Core\Activity\Models\EmailLog::create([
                'sender_id' => auth()->id(),
                'recipient_email' => $report->client->user->email,
                'subject' => 'Website Maintenance Report - ' . $report->maintenance_month . ' - ' . ($report->website?->site_name ?? 'Website'),
                'status' => 'sent',
                'report_id' => $report->id,
            ]);

            \App\Modules\Core\Activity\Models\ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'email_maintenance_report',
                'description' => 'Emailed Maintenance Report #' . $report->id . ' to ' . $report->client->user->email,
                'meta' => [
                    'report_id' => $report->id,
                    'client_id' => $report->client_id,
                ],
            ]);

            session()->flash('success', 'Maintenance report emailed to client successfully!');
        } catch (\Exception $e) {
            \App\Modules\Core\Activity\Models\EmailLog::create([
                'sender_id' => auth()->id(),
                'recipient_email' => $report->client->user->email,
                'subject' => 'Website Maintenance Report - ' . $report->maintenance_month . ' - ' . ($report->website?->site_name ?? 'Website'),
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'report_id' => $report->id,
            ]);

            session()->flash('error', 'Failed to send email: ' . $e->getMessage());
        }
    }

    public function downloadPdf($id)
    {
        $report = MaintenanceReport::with(['client.user', 'website', 'developer', 'plugins', 'attachments'])->findOrFail($id);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('modules.crm.maintenance.pdf-maintenance-report', compact('report'));
        return $pdf->stream("Maintenance-Report-{$report->id}-" . str_replace(' ', '-', $report->maintenance_month) . ".pdf");
    }

    public function render()
    {
        $reports = MaintenanceReport::with(['client.user:id,name,email', 'website:id,site_name,url', 'developer:id,name'])
            ->when($this->search, function ($q) {
                $q->where(function ($sq) {
                    $sq->where('id', 'like', '%' . $this->search . '%')
                      ->orWhereHas('client.user', fn($ssq) => $ssq->where('name', 'like', '%' . $this->search . '%'))
                      ->orWhereHas('client', fn($ssq) => $ssq->where('company_name', 'like', '%' . $this->search . '%'))
                      ->orWhereHas('website', fn($ssq) => $ssq->where('site_name', 'like', '%' . $this->search . '%'));
                });
            })
            ->when($this->clientFilter, fn($q) => $q->where('client_id', $this->clientFilter))
            ->when($this->websiteFilter, fn($q) => $q->where('website_id', $this->websiteFilter))
            ->when($this->statusFilter, fn($q) => $q->where('status', $this->statusFilter))
            ->when($this->tagFilter, function ($q) {
                if ($this->tagFilter === 'normal') {
                    $q->where(function ($sq) {
                        $sq->whereNull('tag')
                           ->orWhere('tag', '')
                           ->orWhere('tag', 'normal');
                    });
                } else {
                    $q->where('tag', $this->tagFilter);
                }
            })
            ->when($this->developerFilter, fn($q) => $q->where('developer_id', $this->developerFilter))
            ->when($this->monthFilter, fn($q) => $q->where('maintenance_month', $this->monthFilter))
            ->when($this->sendFilter === 'sent', fn($q) => $q->whereNotNull('last_sent_at'))
            ->when($this->sendFilter === 'unsent', fn($q) => $q->whereNull('last_sent_at'))
            ->latest()
            ->paginate($this->perPage)
            ->onEachSide(1);

        $clients = collect(\Illuminate\Support\Facades\Cache::remember('crm_mr_clients_dropdown', 300, function () {
            return \Illuminate\Support\Facades\DB::table('adspv_clients as c')
                ->leftJoin('users as u', 'u.id', '=', 'c.user_id')
                ->orderBy('c.company_name')
                ->select('c.id', 'u.name', 'u.email')
                ->get()
                ->map(fn($c) => [
                    'id' => $c->id,
                    'name' => $c->name ?? 'Deleted',
                    'email' => $c->email ?? '',
                ])
                ->values()
                ->toArray();
        }));

        if ($this->clientFilter) {
            $websites = \Illuminate\Support\Facades\DB::table('adspv_websites')
                ->where('client_id', $this->clientFilter)
                ->orderBy('site_name')
                ->get(['id', 'site_name as name', 'url']);
        } else {
            $websites = collect(\Illuminate\Support\Facades\Cache::remember('crm_mr_websites_dropdown', 300, function () {
                return \Illuminate\Support\Facades\DB::table('adspv_websites')
                    ->orderBy('site_name')
                    ->get(['id', 'site_name as name', 'url'])
                    ->map(fn($w) => [
                        'id' => $w->id,
                        'name' => $w->name,
                        'url' => $w->url,
                    ])
                    ->values()
                    ->toArray();
            }));
        }

        $developers = collect(\Illuminate\Support\Facades\Cache::remember('crm_mr_developers_dropdown', 300, function () {
            return User::whereHas('admin')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn($u) => ['id' => $u->id, 'name' => $u->name])
                ->values()
                ->toArray();
        }))->map(fn($u) => (object) $u);

        $availableMonths = collect(\Illuminate\Support\Facades\Cache::remember('crm_mr_available_months', 120, function () {
            return MaintenanceReport::select('maintenance_month')
                ->distinct()
                ->pluck('maintenance_month')
                ->sortByDesc(function ($month) {
                    try {
                        return \Carbon\Carbon::parse($month)->timestamp;
                    } catch (\Exception $e) {
                        return 0;
                    }
                })
                ->values()
                ->toArray();
        }));

        $stats = \Illuminate\Support\Facades\Cache::remember('crm_mr_stats_summary', 60, function () {
            $now = now();
            $prev = now()->subMonth();
            $row = \Illuminate\Support\Facades\DB::table('adspv_maintenance_reports')
                ->selectRaw(
                    "COUNT(*) as total,
                    SUM(CASE WHEN MONTH(created_at) = ? AND YEAR(created_at) = ? THEN 1 ELSE 0 END) as this_month,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft,
                    AVG(CASE WHEN performance_desktop > 0 THEN performance_desktop ELSE NULL END) as avg_desktop,
                    AVG(CASE WHEN performance_desktop > 0 AND MONTH(created_at) = ? AND YEAR(created_at) = ? THEN performance_desktop ELSE NULL END) as avg_this_month,
                    AVG(CASE WHEN performance_desktop > 0 AND MONTH(created_at) = ? AND YEAR(created_at) = ? THEN performance_desktop ELSE NULL END) as avg_last_month",
                    [$now->month, $now->year, $now->month, $now->year, $prev->month, $prev->year]
                )
                ->first();

            $avgThis = (int) round($row->avg_this_month ?? 0);
            $avgLast = (int) round($row->avg_last_month ?? 0);

            return [
                'total' => (int) ($row->total ?? 0),
                'this_month' => (int) ($row->this_month ?? 0),
                'completed' => (int) ($row->completed ?? 0),
                'draft' => (int) ($row->draft ?? 0),
                'avg_desktop' => (int) round($row->avg_desktop ?? 0),
                'score_change' => $avgLast > 0 ? ($avgThis - $avgLast) : 0,
            ];
        });

        $totalReportsCount = $stats['total'];
        $reportsThisMonthCount = $stats['this_month'];
        $completedReportsCount = $stats['completed'];
        $pendingReportsCount = $stats['draft'];
        $averageDesktopScore = $stats['avg_desktop'];
        $scoreChange = $stats['score_change'];

        $hasActiveFilters = $this->search || $this->clientFilter || $this->websiteFilter || $this->statusFilter || $this->tagFilter || $this->developerFilter || $this->monthFilter || $this->sendFilter;

        return view('modules.crm.maintenance.manage-maintenance-reports', [
            'reports' => $reports,
            'clients' => $clients,
            'websites' => $websites,
            'developers' => $developers,
            'availableMonths' => $availableMonths,
            'totalReportsCount' => $totalReportsCount,
            'reportsThisMonthCount' => $reportsThisMonthCount,
            'completedReportsCount' => $completedReportsCount,
            'pendingReportsCount' => $pendingReportsCount,
            'averageDesktopScore' => $averageDesktopScore,
            'scoreChange' => $scoreChange,
            'hasActiveFilters' => $hasActiveFilters,
        ])->layoutData(['title' => 'Maintenance Reports - Aspire Digital Solutions']);
    }
}
