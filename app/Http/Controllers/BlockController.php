<?php

namespace App\Http\Controllers;

use App\Models\Connection;
use App\Models\User;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Blocking is mutual in its effects: neither member sees the other's
 * profile, posts or comments, and they can no longer invite, mention or
 * write to each other. The blocked member is not told.
 */
class BlockController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('settings/Blocks', [
            'members' => User::query()
                ->whereIn('id', DB::table('blocks')->where('blocker_id', $user->id)->select('blocked_id'))
                ->orderBy('name')->get()
                ->map(fn (User $u): array => Present::member($u))->all(),
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        /** @var User $viewer */
        $viewer = $request->user();

        abort_if($viewer->is($user), 422, 'Vous ne pouvez pas vous bloquer vous-même.');
        // The Shita team must stay reachable: it moderates the network.
        abort_if($user->is_admin, 422, 'Un membre de l’équipe Shita ne peut pas être bloqué.');

        DB::table('blocks')->insertOrIgnore([
            'blocker_id' => $viewer->id, 'blocked_id' => $user->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        Connection::between($viewer->id, $user->id)->delete();

        return redirect()->route('blocks.index')->toast("{$user->name} est bloqué.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        DB::table('blocks')->where('blocker_id', $request->user()->id)->where('blocked_id', $user->id)->delete();

        return back()->toast("{$user->name} n’est plus bloqué.");
    }
}
