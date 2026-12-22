<?php

namespace App\Livewire;

use App\Models\Setting;
use Livewire\Component;

class ManageMiscSettings extends Component
{
    public string $adminEmail = '';
    public bool $enableServiceDisconnectNotification = true;
    public bool $saved = false;

    public function mount(): void
    {
        $this->adminEmail = (string) Setting::getValue('admin_notification_email', '');
        $this->enableServiceDisconnectNotification = !Setting::getBool('disable_service_disconnect_notification', false);
    }

    public function save(): void
    {
        $this->saved = false;

        $validated = $this->validate([
            'adminEmail' => ['nullable', 'email', 'max:255'],
            'enableServiceDisconnectNotification' => ['boolean'],
        ], [
            'adminEmail.email' => 'Please enter a valid admin email address.',
        ]);

        Setting::setValue('admin_notification_email', trim((string) ($validated['adminEmail'] ?? '')) ?: null);
        Setting::setValue('disable_service_disconnect_notification', !((bool) $validated['enableServiceDisconnectNotification']));

        $this->saved = true;
    }

    public function render()
    {
        return view('livewire.manage-misc-settings');
    }
}
