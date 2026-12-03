<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\Profession;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PendingController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->isApproved()) {
            return redirect()->route('feed');
        }

        return Inertia::render('Pending', [
            'status' => $user->status->value,
            'rejectionReason' => $user->rejection_reason,
            'profession' => $user->profession->label(),
            'licenseNumber' => $user->license_number,
            'form' => [
                'profession' => $user->profession->value,
                'specialty' => $user->specialty,
                'license_number' => $user->license_number,
                'city' => $user->city,
            ],
            'professions' => Profession::options(),
        ]);
    }

    /**
     * Correct the declared information. A refused request goes back to the
     * verification queue; a suspended account cannot reopen itself.
     */
    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless(in_array($user->status, [AccountStatus::Pending, AccountStatus::Rejected], true), 403);

        $data = $request->validate([
            'profession' => ['required', Rule::enum(Profession::class)],
            'specialty' => ['nullable', 'string', 'max:120'],
            'license_number' => ['nullable', 'required_unless:profession,student', 'string', 'max:60'],
            'city' => ['required', 'string', 'max:120'],
        ]);

        $user->fill($data)->forceFill(['status' => AccountStatus::Pending, 'rejection_reason' => null])->save();

        return back()->toast('Votre demande a été renvoyée pour vérification.');
    }
}
