<?php

namespace App\Http\Controllers;

use App\Models\ProfileView;
use App\Models\User;
use App\Support\Present;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileViewController extends Controller
{
    /**
     * Who opened the member's profile over the last 90 days.
     */
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $views = ProfileView::query()->where('viewed_id', $user->id)
            ->where('viewed_on', '>=', now()->subDays(90)->toDateString())
            ->whereHas('viewer', fn ($q) => $q->approved())->whereNotIn('viewer_id', $user->blockedIds())
            ->with('viewer')->latest('updated_at')->get()
            ->unique('viewer_id')->take(50);

        return Inertia::render('members/Views', [
            'views' => $views->map(fn (ProfileView $view): array => [
                'member' => Present::member($view->viewer),
                'viewed_at' => $view->updated_at->toIso8601String(),
            ])->values()->all(),
        ]);
    }
}
