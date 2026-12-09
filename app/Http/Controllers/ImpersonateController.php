<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Modules\Core\Activity\Models\ActivityLog;
use Illuminate\Http\Request;

class ImpersonateController extends Controller
{
    public function start(Request $request, $userId)
    {
        $currentUser = auth()->user();

        $isAdmin = $currentUser && $currentUser->admin && $currentUser->admin->is_active;
        $isStaff = $currentUser && $currentUser->staff && $currentUser->staff->status === 'active';

        // Security check: Only active administrators or active staff can initiate impersonation
        if (!$isAdmin && !$isStaff) {
            abort(403, 'Unauthorized action.');
        }

        $targetUser = User::with(['client', 'staff', 'admin'])->findOrFail($userId);

        // Prevent self-impersonation
        if ($currentUser->id === $targetUser->id) {
            return redirect()->back()->with('error', 'You cannot impersonate yourself.');
        }

        $requestedPortal = strtolower((string) $request->query('portal', ''));
        $selectedPortal = match (true) {
            $requestedPortal === 'staff' && $targetUser->staff !== null => 'staff',
            $requestedPortal === 'client' && $targetUser->client !== null => 'client',
            $requestedPortal === 'admin' && $targetUser->admin !== null => 'admin',
            $targetUser->client !== null => 'client',
            $targetUser->staff !== null => 'staff',
            $targetUser->admin !== null => 'admin',
            default => 'user',
        };

        $targetRoleName = match ($selectedPortal) {
            'staff'  => 'Staff Member',
            'client' => 'Client Portal',
            'admin'  => 'Administrator',
            default  => 'User',
        };

        // Record Activity Log BEFORE changing session
        ActivityLog::create([
            'user_id'       => $currentUser->id,
            'action'        => 'impersonated',
            'loggable_type' => User::class,
            'loggable_id'   => $targetUser->id,
            'description'   => "{$currentUser->name} (" . ($isAdmin ? 'Administrator' : 'Staff') . ") switched session to {$targetUser->name} ({$targetRoleName}).",
            'meta'          => [
                'ip'                => request()->ip(),
                'agent'             => request()->userAgent(),
                'impersonator_id'   => $currentUser->id,
                'impersonator_name' => $currentUser->name,
                'target_user_id'    => $targetUser->id,
                'target_user_name'  => $targetUser->name,
                'target_role'       => $targetRoleName,
            ]
        ]);

        // Ensure target user is marked as verified so verification middleware doesn't block
        if (is_null($targetUser->email_verified_at)) {
            $targetUser->forceFill(['email_verified_at' => now()])->save();
        }

        // Store the original admin/staff ID and target portal in the session
        session()->put('impersonator_id', $currentUser->id);
        session()->put('impersonated_portal', $selectedPortal);

        // Log in as target user
        auth()->login($targetUser);

        // Update last_login_at on the client/staff record
        if ($targetUser->client) {
            $targetUser->client->update(['last_login_at' => now()]);
        }
        if ($targetUser->staff) {
            $targetUser->staff->update(['last_login_at' => now()]);
        }

        // Redirect directly to the selected portal dashboard
        if ($selectedPortal === 'client') {
            return redirect()->route('client.dashboard')->with('success', "Logged in as {$targetUser->name}");
        }
        if ($selectedPortal === 'staff') {
            return redirect()->route('staff.dashboard')->with('success', "Logged in as {$targetUser->name}");
        }
        if ($selectedPortal === 'admin') {
            return redirect()->route('admin.dashboard')->with('success', "Logged in as {$targetUser->name}");
        }

        return redirect()->route('dashboard')->with('success', "Logged in as {$targetUser->name}");
    }

    public function stop()
    {
        if (session()->has('impersonator_id')) {
            $originalId = session()->get('impersonator_id');
            $impersonatedUser = auth()->user();
            $impersonatedPortal = session()->pull('impersonated_portal');
            session()->forget('impersonator_id');

            $originalAdmin = User::findOrFail($originalId);

            $impersonatedRoleName = match ($impersonatedPortal) {
                'staff'  => 'Staff Member',
                'client' => 'Client Portal',
                'admin'  => 'Administrator',
                default  => match (true) {
                    $impersonatedUser?->staff !== null => 'Staff Member',
                    $impersonatedUser?->client !== null => 'Client Portal',
                    default => 'User',
                },
            };

            // Record Activity Log for switching back
            ActivityLog::create([
                'user_id'       => $originalAdmin->id,
                'action'        => 'switched_back',
                'loggable_type' => User::class,
                'loggable_id'   => $impersonatedUser?->id ?? $originalAdmin->id,
                'description'   => "{$originalAdmin->name} (Administrator) returned to administrator panel from {$impersonatedUser?->name} ({$impersonatedRoleName}).",
                'meta'          => [
                    'ip'                 => request()->ip(),
                    'agent'              => request()->userAgent(),
                    'admin_id'           => $originalAdmin->id,
                    'admin_name'         => $originalAdmin->name,
                    'previous_user_id'   => $impersonatedUser?->id,
                    'previous_user_name' => $impersonatedUser?->name,
                ]
            ]);

            auth()->login($originalAdmin);

            return redirect()->route('dashboard')->with('success', 'Returned to administrator panel.');
        }

        return redirect()->route('dashboard');
    }
}
