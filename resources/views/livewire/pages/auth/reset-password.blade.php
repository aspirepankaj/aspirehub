<?php

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

new #[Layout('layouts.auth')] class extends Component
{
    #[Locked]
    public string $token = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public bool $tokenExpired = false;

    /**
     * Mount the component.
     */
    public function mount(string $token): void
    {
        $this->token = $token;

        $this->email = request()->string('email');

        if ($this->email !== '') {
            $user = \App\Models\User::where('email', $this->email)->first();
            if (!$user || !Password::broker()->tokenExists($user, $this->token)) {
                $this->tokenExpired = true;
            }
        }
    }

    /**
     * Reset the password for the given user.
     */
    public function resetPassword(): void
    {
        $this->validate([
            'token' => ['required'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $status = Password::reset(
            $this->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) {
                $user->forceFill([
                    'password' => Hash::make($this->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status != Password::PASSWORD_RESET) {
            if ($status === Password::INVALID_TOKEN) {
                $this->tokenExpired = true;
            }
            $this->addError('email', __($status));

            return;
        }

        $user = \App\Models\User::where('email', $this->email)->first();
        if ($user) {
            \App\Modules\Core\Activity\Models\ActivityLog::create([
                'user_id' => $user->id,
                'action' => 'password_reset_completed',
                'description' => "Successfully reset password for: {$this->email}",
                'meta' => [
                    'ip' => request()->ip(),
                    'agent' => request()->userAgent(),
                ],
            ]);
        }

        Session::flash('status', __($status));

        $this->redirectRoute('login', navigate: true);
    }
}; ?>

<div>
    @if($tokenExpired)
        <div style="padding: 22px; border-radius: 14px; background-color: #fef2f2; border: 1px solid #fecaca; text-align: center;" class="space-y-4">
            <div style="width: 48px; height: 48px; margin: 0 auto; border-radius: 9999px; background-color: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center;">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                </svg>
            </div>
            <div>
                <h3 style="font-size: 16px; font-weight: 800; color: #991b1b; margin: 0 0 6px 0;">
                    Reset Link Expired or Already Used
                </h3>
                <p style="font-size: 13px; line-height: 1.55; color: #7f1d1d; margin: 0;">
                    This password reset link has expired or has already been used. Please request a new reset link or sign in to your account.
                </p>
            </div>
            <div style="display: flex; flex-direction: column; gap: 8px; padding-top: 4px;">
                <a href="{{ route('password.request') }}" wire:navigate
                   style="display: block; padding: 11px 16px; border-radius: 10px; background-color: #135266; color: #ffffff; font-size: 13px; font-weight: 700; text-decoration: none;">
                    Request New Reset Link
                </a>
                <a href="{{ route('login') }}" wire:navigate
                   style="display: block; padding: 10px 16px; border-radius: 10px; background-color: #ffffff; border: 1px solid #e2e8f0; color: #334155; font-size: 13px; font-weight: 700; text-decoration: none;">
                    Back to Login
                </a>
            </div>
        </div>
    @else
    <form wire:submit="resetPassword" class="space-y-5">
        <!-- Email Address -->
        <div>
            <label for="email" class="block text-xs font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Email Address') }}</label>
            <input wire:model="email" id="email" 
                   type="email" name="email" required autofocus autocomplete="username" 
                   class="block mt-1.5 w-full px-4.5 py-3 rounded-xl bg-white/50 dark:bg-slate-900/40 border border-slate-200/50 dark:border-slate-800/40 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/50 focus:border-indigo-500 transition duration-150" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <label for="password" class="block text-xs font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('New Password') }}</label>
            <input wire:model="password" id="password" 
                   type="password" name="password" required autocomplete="new-password" 
                   placeholder="••••••••"
                   class="block mt-1.5 w-full px-4.5 py-3 rounded-xl bg-white/50 dark:bg-slate-900/40 border border-slate-200/50 dark:border-slate-800/40 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/50 focus:border-indigo-500 transition duration-150" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div>
            <label for="password_confirmation" class="block text-xs font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Confirm Password') }}</label>
            <input wire:model="password_confirmation" id="password_confirmation" 
                   type="password" name="password_confirmation" required autocomplete="new-password" 
                   placeholder="••••••••"
                   class="block mt-1.5 w-full px-4.5 py-3 rounded-xl bg-white/50 dark:bg-slate-900/40 border border-slate-200/50 dark:border-slate-800/40 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/50 focus:border-indigo-500 transition duration-150" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div>
            <button type="submit" class="w-full mt-2 py-3.5 px-4 bg-gradient-to-r from-indigo-500 to-indigo-600 hover:from-indigo-600 hover:to-indigo-700 active:scale-95 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/15 hover:shadow-indigo-500/25 transition duration-150 cursor-pointer flex items-center justify-center">
                <span>Reset Password</span>
            </button>
        </div>
    </form>
    @endif
</div>
