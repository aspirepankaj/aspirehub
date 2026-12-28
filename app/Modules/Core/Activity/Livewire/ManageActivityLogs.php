<?php

namespace App\Modules\Core\Activity\Livewire;

use App\Models\User;
use App\Modules\Core\Activity\Models\ActivityLog;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class ManageActivityLogs extends Component
{
    use WithPagination;

    public string $search = '';
    public string $actionFilter = '';
    public string $userFilter = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public int $perPage = 20;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function updatingActionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingUserFilter(): void
    {
        $this->resetPage();
    }

    public function updatingDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingDateTo(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->actionFilter = '';
        $this->userFilter = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->resetPage();
    }

    public function render()
    {
        $logs = ActivityLog::with(['user.admin:id,user_id', 'user.staff:id,user_id', 'user.client:id,user_id'])
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('description', 'like', '%' . $this->search . '%')
                        ->orWhereHas('user', function ($uq) {
                            $uq->where('name', 'like', '%' . $this->search . '%');
                        });
                });
            })
            ->when($this->actionFilter, function ($q) {
                $q->where('action', $this->actionFilter);
            })
            ->when($this->userFilter !== '', function ($q) {
                if ($this->userFilter === 'system') {
                    $q->whereNull('user_id');
                } elseif ($this->userFilter === 'role:admin') {
                    $q->whereHas('user.admin');
                } elseif ($this->userFilter === 'role:staff') {
                    $q->whereHas('user.staff');
                } elseif ($this->userFilter === 'role:client') {
                    $q->whereHas('user.client');
                } elseif (str_starts_with($this->userFilter, 'user:')) {
                    $uid = (int) substr($this->userFilter, 5);
                    if ($uid > 0) {
                        $q->where('user_id', $uid);
                    }
                }
            })
            ->when($this->dateFrom, function ($q) {
                $q->whereDate('created_at', '>=', $this->dateFrom);
            })
            ->when($this->dateTo, function ($q) {
                $q->whereDate('created_at', '<=', $this->dateTo);
            })
            ->latest()
            ->paginate($this->perPage);

        $adminUsers = User::whereHas('admin')->orderBy('name')->get(['id', 'name']);
        $staffUsers = User::whereHas('staff')->orderBy('name')->get(['id', 'name']);

        $hasActiveFilters = $this->search || $this->actionFilter || $this->userFilter || $this->dateFrom || $this->dateTo;

        return view('modules.core.activity.manage-activity-logs', [
            'logs' => $logs,
            'adminUsers' => $adminUsers,
            'staffUsers' => $staffUsers,
            'hasActiveFilters' => $hasActiveFilters,
        ])->layoutData(['title' => 'System Activity Logs - Aspire Digital Solutions']);
    }
}
