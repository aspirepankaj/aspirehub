<?php

namespace App\Modules\Client\Dashboard\Livewire;

use App\Modules\CRM\Documents\Models\Document;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.client-portal')]
class ClientDocuments extends Component
{
    use WithPagination, WithFileUploads;

    public string $search = '';
    public string $selectedCategory = 'All';

    // Add Resource modal fields
    public string $title = '';
    public string $website_id = '';
    public string $resource_type = 'file'; // 'file' or 'link'
    public $file = null;
    public string $url = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function selectCategory(string $category): void
    {
        $this->selectedCategory = $category;
        $this->resetPage();
    }

    public function saveResource(): void
    {
        $user = Auth::user();
        $client = DB::table('adspv_clients')->where('user_id', $user->id)->first();
        abort_if(!$client, 404, 'Client not found.');

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'website_id' => [
                'nullable',
                Rule::exists('adspv_websites', 'id')->where(fn ($q) => $q->where('client_id', $client->id)),
            ],
            'resource_type' => ['required', 'in:file,link'],
        ];

        if ($this->resource_type === 'file') {
            $rules['file'] = ['required', 'file', 'max:51200', 'mimes:pdf,xls,xlsx,txt,doc,docx,zip,csv,ppt,pptx,jpg,jpeg,png,gif,webp,svg,mp4,mov'];
        } else {
            $rules['url'] = ['required', 'url', 'max:2048'];
        }

        $this->validate($rules);

        $data = [
            'client_id' => (int) $client->id,
            'website_id' => $this->website_id !== '' ? (int) $this->website_id : null,
            'title' => trim($this->title),
            'resource_type' => $this->resource_type,
            'added_by' => $user->id,
        ];

        if ($this->resource_type === 'file' && $this->file) {
            $originalName = $this->file->getClientOriginalName();
            $ext = strtolower($this->file->getClientOriginalExtension());
            $size = (int) $this->file->getSize();
            $path = $this->file->store('documents', 'public');

            $data['file_path'] = $path;
            $data['file_name'] = $originalName;
            $data['file_type'] = $ext;
            $data['file_size'] = $size;
            $data['url'] = null;
        } else {
            $data['url'] = trim($this->url);
            $data['file_path'] = null;
            $data['file_name'] = null;
            $data['file_type'] = null;
            $data['file_size'] = 0;
        }

        Document::create($data);

        $this->reset(['title', 'website_id', 'file', 'url']);
        $this->resource_type = 'file';
        session()->flash('success', 'Resource added successfully!');
        $this->dispatch('close-client-resource-modal');
    }

    public function downloadDocument(int $id)
    {
        $user = Auth::user();
        $client = DB::table('adspv_clients')->where('user_id', $user->id)->first();
        $doc = DB::table('adspv_documents')
            ->where('id', $id)
            ->when($client, fn ($q) => $q->where('client_id', $client->id))
            ->first();

        if ($doc && $doc->file_path && Storage::disk('public')->exists($doc->file_path)) {
            return Storage::disk('public')->download($doc->file_path, $doc->file_name);
        }
        session()->flash('error', 'File not found on server.');
    }

    public function getCategory($doc)
    {
        $name = strtolower(($doc->file_name ?? $doc->url) . ' ' . $doc->title);

        if (str_contains($name, 'report') || str_contains($name, 'maintenance') || str_contains($name, 'marketing') || str_contains($name, 'analytics')) {
            return 'Reports';
        }
        if (str_contains($name, 'invoice') || str_contains($name, 'bill')) {
            return 'Invoices';
        }
        if (str_contains($name, 'contract') || str_contains($name, 'agreement') || str_contains($name, 'terms')) {
            return 'Contracts';
        }
        if (str_contains($name, 'guide') || str_contains($name, 'manual') || str_contains($name, 'tutorial') || str_contains($name, 'sheet') || str_contains($name, 'url')) {
            return 'Guides';
        }
        if (str_contains($name, 'training') || str_contains($name, 'onboarding') || str_contains($name, 'course')) {
            return 'Training';
        }
        return 'Downloads';
    }

    public function render()
    {
        $user = Auth::user();
        $client = DB::table('adspv_clients')->where('user_id', $user->id)->first();

        abort_if(!$client, 404, 'Client not found.');

        $clientWebsites = DB::table('adspv_websites')
            ->where('client_id', $client->id)
            ->where('status', 'active')
            ->orderBy('site_name')
            ->get(['id', 'site_name']);

        // Get all client documents (both client-level and website-linked)
        $allDocs = DB::table('adspv_documents as d')
            ->leftJoin('adspv_websites as w', 'w.id', '=', 'd.website_id')
            ->where('d.client_id', $client->id)
            ->when($this->search, function ($query) {
                $query->where(function ($sub) {
                    $sub->where('d.title', 'like', '%' . $this->search . '%')
                        ->orWhere('d.file_name', 'like', '%' . $this->search . '%')
                        ->orWhere('w.site_name', 'like', '%' . $this->search . '%');
                });
            })
            ->select('d.*', 'w.site_name as website_name')
            ->orderByDesc('d.created_at')
            ->get();

        // Classify and filter by category in PHP collection
        $filteredDocs = $allDocs->map(function ($doc) {
            $doc->category = $this->getCategory($doc);
            return $doc;
        });

        if ($this->selectedCategory !== 'All') {
            $filteredDocs = $filteredDocs->filter(function ($doc) {
                return $doc->category === $this->selectedCategory;
            });
        }

        return view('modules.client.dashboard.client-documents', [
            'documents' => $filteredDocs,
            'clientWebsites' => $clientWebsites,
        ])->layoutData(['title' => 'Resources']);
    }
}
