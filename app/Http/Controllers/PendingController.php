<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PendingController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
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
        ]);
    }
}
