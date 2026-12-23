<?php

namespace App\Services;

use App\Mail\ClientAccessInviteMail;
use App\Modules\CRM\Clients\Models\Client;
use App\Modules\Core\Activity\Models\ActivityLog;
use App\Modules\Core\Activity\Models\EmailLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ClientAccessNotificationService
{
    public const RESET_VALID_DAYS = 3;

    /**
     * Send either a 3-day password reset link OR a newly generated shared password to the client.
     *
     * @param  string  $mode  'reset_link' | 'share_password'
     * @return array{mode: string, email: string, name: string, shared_password: ?string, reset_url: ?string}
     */
    public function sendAccessAndResetInvite(int $clientId, string $mode = 'reset_link'): array
    {
        $mode = in_array($mode, ['reset_link', 'share_password'], true) ? $mode : 'reset_link';

        $client = Client::with('user')->findOrFail($clientId);
        $user = $client->user;

        if (!$user || empty($user->email)) {
            throw new \RuntimeException('This client does not have a valid user email address.');
        }

        $sharedPassword = null;
        $resetUrl = null;
        $loginUrl = route('login');
        $recipientName = $user->name ?: ($client->company_name ?: 'Client');

        if ($mode === 'share_password') {
            $sharedPassword = $this->generateReadablePassword();

            $user->forceFill([
                'password' => Hash::make($sharedPassword),
                'remember_token' => Str::random(60),
            ])->save();

            $subject = 'AspireHub Client Portal Login Credentials';
            $actionDesc = "Shared newly generated portal password with {$user->email} ({$client->company_name})";
        } else {
            $token = Password::broker()->createToken($user);
            $resetUrl = route('password.reset', [
                'token' => $token,
                'email' => $user->email,
            ]);

            $subject = 'Reset AspireHub Client Portal Password';
            $actionDesc = "Sent 3-day password reset link to {$user->email} ({$client->company_name})";
        }

        $mailable = new ClientAccessInviteMail(
            client: $client,
            recipientName: $recipientName,
            recipientEmail: $user->email,
            sharedPassword: $sharedPassword,
            loginUrl: $loginUrl,
            resetUrl: $resetUrl,
            validDays: self::RESET_VALID_DAYS,
            mode: $mode,
        );

        $subject = $mailable->envelope()->subject;

        Mail::to($user->email)->send($mailable);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'module' => 'clients',
            'action' => $mode === 'share_password' ? 'shared_client_password' : 'sent_password_reset_link',
            'description' => $actionDesc,
            'properties' => [
                'client_id' => $client->id,
                'target_user_id' => $user->id,
                'email' => $user->email,
                'mode' => $mode,
                'valid_days' => $mode === 'reset_link' ? self::RESET_VALID_DAYS : null,
            ],
            'ip_address' => request()->ip(),
        ]);

        EmailLog::create([
            'sender_id' => Auth::id(),
            'recipient_email' => $user->email,
            'subject' => $subject,
            'status' => 'sent',
        ]);

        return [
            'mode' => $mode,
            'email' => $user->email,
            'name' => $recipientName,
            'shared_password' => $sharedPassword,
            'reset_url' => $resetUrl,
        ];
    }

    protected function generateReadablePassword(): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghjkmnpqrstuvwxyz';
        $digits = '23456789';
        $symbols = '@#$!';

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
            $symbols[random_int(0, strlen($symbols) - 1)],
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
        ];

        shuffle($chars);

        return implode('', $chars);
    }
}
