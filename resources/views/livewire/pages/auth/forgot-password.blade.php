<?php

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.auth')] class extends Component
{
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->email = trim($this->email);

        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        try {
            $status = Password::sendResetLink(
                $this->only('email')
            );
        } catch (\Throwable $e) {
            \App\Modules\Core\Activity\Models\EmailLog::create([
                'sender_id' => null,
                'recipient_email' => $this->email,
                'subject' => 'Reset Your Aspire Digital Solutions Password',
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            $this->addError('email', 'Unable to send reset email right now. Please try again.');

            return;
        }

        if ($status != Password::RESET_LINK_SENT) {
            // Log failed link attempt
            \App\Modules\Core\Activity\Models\EmailLog::create([
                'sender_id' => null,
                'recipient_email' => $this->email,
                'subject' => 'Reset Your Aspire Digital Solutions Password',
                'status' => 'failed',
                'error_message' => __($status),
            ]);

            $this->addError('email', __($status));

            return;
        }

        // Log successful email dispatch
        \App\Modules\Core\Activity\Models\EmailLog::create([
            'sender_id' => null,
            'recipient_email' => $this->email,
            'subject' => 'Reset Your Aspire Digital Solutions Password',
            'status' => 'sent',
        ]);

        $user = \App\Models\User::where('email', $this->email)->first();
        if ($user) {
            // Log activity log
            \App\Modules\Core\Activity\Models\ActivityLog::create([
                'user_id' => $user->id,
                'action' => 'password_reset_requested',
                'description' => "Requested password reset link for: {$this->email}",
                'meta' => [
                    'ip' => request()->ip(),
                    'agent' => request()->userAgent(),
                ],
            ]);
        }

        $this->reset('email');

        session()->flash('status', __($status));
    }
}; ?>

<div>
    <div class="mb-5 text-sm text-slate-500 dark:text-slate-400 leading-relaxed font-medium">
        {{ __('Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.') }}
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form wire:submit="sendPasswordResetLink" class="space-y-5">
        <!-- Email Address -->
        <div>
            <label for="email" class="block text-xs font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Email Address') }}</label>
            <input wire:model="email" id="email" 
                   type="email" name="email" required autofocus 
                   placeholder="admin@aspiredigitalsolutions.com"
                   class="block mt-1.5 w-full px-4.5 py-3 rounded-xl bg-white/50 dark:bg-slate-900/40 border border-slate-200/50 dark:border-slate-800/40 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/50 focus:border-indigo-500 transition duration-150" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between pt-1">
            <a class="text-xs font-semibold text-slate-600 dark:text-slate-400 hover:underline" href="{{ route('login') }}" wire:navigate>
                Back to Sign In
            </a>
            
            <button type="submit"
                    wire:loading.attr="disabled"
                    wire:target="sendPasswordResetLink"
                    class="disabled:opacity-75 disabled:cursor-not-allowed py-3 px-5 bg-gradient-to-r from-indigo-500 to-indigo-600 hover:from-indigo-600 hover:to-indigo-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-lg shadow-indigo-500/15 hover:shadow-indigo-500/25 transition duration-150 cursor-pointer flex items-center justify-center space-x-2">
                <svg wire:loading wire:target="sendPasswordResetLink" class="animate-spin h-4 w-4 text-white shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span wire:loading.remove wire:target="sendPasswordResetLink">Send Reset Link</span>
                <span wire:loading wire:target="sendPasswordResetLink">Sending Reset Link...</span>
            </button>
        </div>

        <div wire:loading.flex wire:target="sendPasswordResetLink" class="items-center gap-2.5 px-3.5 py-2.5 rounded-xl bg-indigo-50/80 dark:bg-indigo-950/40 border border-indigo-200/60 dark:border-indigo-800/40 text-xs font-medium text-indigo-700 dark:text-indigo-300">
            <svg class="animate-spin h-3.5 w-3.5 text-indigo-600 dark:text-indigo-400 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span>Sending password reset link to your email, please wait...</span>
        </div>
    </form>
</div>
