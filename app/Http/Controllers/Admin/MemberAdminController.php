<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class MemberAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $status = AccountStatus::tryFrom((string) $request->query('status'));
        $search = Str::lower(trim((string) $request->query('q')));

        $members = User::query()
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereRaw('lower(name) like ?', ["%{$search}%"])
                ->orWhereRaw('lower(email) like ?', ["%{$search}%"])
                ->orWhere('license_number', 'like', "%{$search}%")))
            ->latest('id')->simplePaginate(30)->withQueryString();

        return Inertia::render('admin/Members', [
            'members' => array_map(fn (User $u): array => [
                ...Present::member($u),
                'email' => $u->email,
                'license_number' => $u->license_number,
                'status' => $u->status->value,
                'status_label' => $u->status->label(),
                'status_reason' => $u->rejection_reason,
                'is_admin' => $u->is_admin,
                'registered_at' => $u->created_at?->toIso8601String(),
            ], $members->items()),
            'nextPageUrl' => $members->nextPageUrl(),
            'previousPageUrl' => $members->previousPageUrl(),
            'statuses' => AccountStatus::options(),
            'filters' => ['status' => $status?->value, 'q' => trim((string) $request->query('q'))],
        ]);
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is_admin, 422, 'Un administrateur ne peut pas être suspendu.');

        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        $user->forceFill([
            'status' => AccountStatus::Suspended,
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
            'rejection_reason' => $data['reason'],
        ])->save();

        return back()->toast("{$user->name} est suspendu.");
    }

    /**
     * Give access (back) to a suspended or rejected member.
     */
    public function reinstate(Request $request, User $user): RedirectResponse
    {
        $user->forceFill([
            'status' => AccountStatus::Approved,
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
            'rejection_reason' => null,
        ])->save();

        $user->notify(new ActivityNotification(
            'account_approved',
            'Votre accès à ShitaConnect est rétabli.',
            route('feed', absolute: false),
        ));

        return back()->toast("L’accès de {$user->name} est rétabli.");
    }
}
