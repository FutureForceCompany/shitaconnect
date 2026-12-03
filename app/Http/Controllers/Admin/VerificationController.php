<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The Shita team checks each member's professional status (and each
 * organisation page) before it becomes visible on the network.
 */
class VerificationController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/Verifications', [
            'members' => User::query()->where('status', AccountStatus::Pending->value)->oldest()->get()
                ->map(fn (User $u): array => [
                    ...Present::member($u),
                    'email' => $u->email,
                    'email_verified' => $u->email_verified_at !== null,
                    'phone' => $u->phone,
                    'license_number' => $u->license_number,
                    'has_proof' => $u->proof_path !== null,
                    'registered_at' => $u->created_at?->toIso8601String(),
                ])->all(),
            'organizations' => Organization::query()->where('status', AccountStatus::Pending->value)
                ->with('admins')->oldest()->get()
                ->map(fn (Organization $o): array => [
                    ...Present::organization($o),
                    'address' => $o->address,
                    'website' => $o->website,
                    'phone' => $o->phone,
                    'description' => $o->description,
                    'requested_by' => $o->admins->map(fn (User $u): array => Present::member($u))->all(),
                ])->all(),
            'counts' => [
                'approved_members' => User::query()->approved()->count(),
                'approved_organizations' => Organization::query()->approved()->count(),
            ],
        ]);
    }

    /**
     * The supporting document is only ever served to the Shita team.
     */
    public function proof(User $user): StreamedResponse
    {
        abort_unless($user->proof_path !== null && Storage::disk('local')->exists($user->proof_path), 404);

        return Storage::disk('local')->response($user->proof_path, headers: ['Cache-Control' => 'no-store, private']);
    }

    public function approveMember(Request $request, User $user): RedirectResponse
    {
        // The document has served its purpose: it is not kept once the member is verified.
        if ($user->proof_path) {
            Storage::disk('local')->delete($user->proof_path);
        }

        $user->forceFill([
            'status' => AccountStatus::Approved,
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
            'rejection_reason' => null,
            'proof_path' => null,
        ])->save();

        $user->notify(new ActivityNotification(
            'account_approved',
            'Votre compte est vérifié. Bienvenue sur ShitaConnect !',
            route('me.edit', absolute: false),
        ));

        return back()->toast("{$user->name} est maintenant membre vérifié.");
    }

    public function rejectMember(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422);

        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        $user->forceFill([
            'status' => AccountStatus::Rejected,
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
            'rejection_reason' => $data['reason'],
        ])->save();

        return back()->toast("La demande de {$user->name} a été refusée.");
    }

    public function approveOrganization(Organization $organization): RedirectResponse
    {
        $organization->update(['status' => AccountStatus::Approved, 'reviewed_at' => now()]);

        foreach ($organization->admins as $admin) {
            $admin->notify(new ActivityNotification(
                'organization_approved',
                "La page « {$organization->name} » est validée et visible des membres.",
                route('organizations.show', $organization, absolute: false),
            ));
        }

        return back()->toast("La page {$organization->name} est validée.");
    }

    public function rejectOrganization(Organization $organization): RedirectResponse
    {
        $organization->update(['status' => AccountStatus::Rejected, 'reviewed_at' => now()]);

        return back()->toast("La page {$organization->name} a été refusée.");
    }
}
