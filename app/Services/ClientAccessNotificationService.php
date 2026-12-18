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
     * Generate a temporary shared password + 3-day password reset link and email both to the client.
     *
     * @return array{email: string, name: string, shared_password: string, reset_url: string}
     */
    public function sendAccessAndResetInvite(int $clientId): array
    {
        $client = Client::with('user')->findOrFail($clientId);
        $user = $client->user;

        if (!$user || empty($user->email)) {
            throw new \RuntimeException('This client does not have a valid user email address.');
        }

        // Generate a readable, strong temporary password so the client can log in immediately
        $sharedPassword = $this->generateReadablePassword();

        $user->forceFill([
            'password' => Hash::make($sharedPassword),
            'remember_token' => Str::random(60),
        ])->save();

        // Create a reset token using the configured 3-day (4320 min) broker
        $token = Password::broker()->createToken($user);

        $loginUrl = route('login');
        $resetUrl = route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]);

        $recipientName = $user->name ?: ($client->company_name ?: 'Client');

        $mailable = new ClientAccessInviteMail(
            client: $client,
            recipientName: $recipientName,
            recipientEmail: $user->email,
            sharedPassword: $sharedPassword,
            loginUrl: $loginUrl,
            resetUrl: $resetUrl,
            validDays: self::RESET_VALID_DAYS,
        );

        Mail::to($user->email)->send($mailable);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'module' => 'clients',
            'action' => 'sent_access_invite',
            'description' => "Sent portal login credentials & 3-day password reset link to {$user->email} ({$client->company_name})",
            'properties' => [
                'client_id' => $client->id,
                'target_user_id' => $user->id,
                'email' => $user->email,
                'valid_days' => self::RESET_VALID_DAYS,
            ],
            'ip_address' => request()->ip(),
        ]);

        EmailLog::create([
            'sender_id' => Auth::id(),
            'recipient_email' => $user->email,
            'subject' => 'Your AspireHub Client Portal Access & Password Reset Link',
            'status' => 'sent',
        ]);

        return [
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
