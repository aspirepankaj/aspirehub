<?php

namespace App\Livewire;

use App\Models\Setting;
use Livewire\Component;

class ManageMiscSettings extends Component
{
    public string $adminEmail = '';
    public string $adminCcEmail = '';
    public bool $enableServiceDisconnectNotification = true;
    public bool $saved = false;

    public function mount(): void
    {
        $this->adminEmail = (string) Setting::getValue('admin_notification_email', '');
        $this->adminCcEmail = (string) Setting::getValue('admin_notification_cc_email', '');
        $this->enableServiceDisconnectNotification = !Setting::getBool('disable_service_disconnect_notification', false);
    }

    public function save(): void
    {
        $this->saved = false;

        $emailListRule = function (string $attribute, mixed $value, \Closure $fail): void {
            $raw = trim((string) $value);
            if ($raw === '') {
                return;
            }
            $parts = array_filter(array_map('trim', explode(',', $raw)), fn($e) => $e !== '');
            foreach ($parts as $email) {
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $fail("Invalid email address: {$email}");
                    return;
                }
            }
        };

        $validated = $this->validate([
            'adminEmail' => ['nullable', 'string', 'max:1000', $emailListRule],
            'adminCcEmail' => ['nullable', 'string', 'max:1000', $emailListRule],
            'enableServiceDisconnectNotification' => ['boolean'],
        ]);

        $normalizedTo = $this->normalizeEmailList($validated['adminEmail'] ?? '');
        $normalizedCc = $this->normalizeEmailList($validated['adminCcEmail'] ?? '');

        $this->adminEmail = (string) ($normalizedTo ?? '');
        $this->adminCcEmail = (string) ($normalizedCc ?? '');

        Setting::setValue('admin_notification_email', $normalizedTo);
        Setting::setValue('admin_notification_cc_email', $normalizedCc);
        Setting::setValue('disable_service_disconnect_notification', !((bool) $validated['enableServiceDisconnectNotification']));

        $this->saved = true;
    }

    private function normalizeEmailList(?string $raw): ?string
    {
        $emails = collect(explode(',', trim((string) $raw)))
            ->map(fn($e) => trim($e))
            ->filter(fn($e) => $e !== '')
            ->unique(fn($e) => strtolower($e))
            ->values()
            ->all();

        return !empty($emails) ? implode(', ', $emails) : null;
    }

    public function render()
    {
        return view('livewire.manage-misc-settings');
    }
}
