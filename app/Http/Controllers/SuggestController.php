<?php

namespace App\Http\Controllers;

use App\Models\PostTag;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Suggestions shown while typing "@" or "#" in a post or a comment, and the
 * hashtags a member follows.
 */
class SuggestController extends Controller
{
    public function members(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $search = Str::lower(trim((string) $request->query('q')));
        $connections = $user->connectionIds();

        $members = User::query()->approved()->whereKeyNot($user->id)->whereNotIn('id', $user->blockedIds())
            ->when($search !== '', fn ($q) => $q->whereRaw('lower(name) like ?', ['%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%']))
            // Without a query, only suggest the member's own connections.
            ->when($search === '', fn ($q) => $q->whereIn('id', $connections))
            ->orderBy('name')->limit(40)->get()
            ->sortBy(fn (User $u): int => in_array($u->id, $connections, true) ? 0 : 1)->take(6);

        return response()->json($members->map(fn (User $u): array => [
            'id' => $u->id,
            'name' => $u->name,
            'headline' => $u->headline ?? $u->profession->label(),
            'avatar' => $u->avatar,
        ])->values());
    }

    public function tags(Request $request): JsonResponse
    {
        $search = Str::lower(ltrim(trim((string) $request->query('q')), '#'));

        $tags = PostTag::query()
            ->when($search !== '', fn ($q) => $q->where('tag', 'like', str_replace(['%', '_'], ['\%', '\_'], $search).'%'))
            ->selectRaw('tag, count(*) as posts')->groupBy('tag')
            ->orderByDesc('posts')->orderBy('tag')->limit(6)->get();

        return response()->json($tags->map(fn (PostTag $t): array => [
            'tag' => $t->tag, 'posts' => (int) $t->getAttribute('posts'),
        ]));
    }

    /**
     * Follow or unfollow a hashtag: its posts then show in "Mon réseau".
     */
    public function followTag(Request $request, string $tag): RedirectResponse
    {
        $tag = mb_strtolower($tag);
        abort_unless(preg_match('/^[\p{L}\p{N}_]{2,50}$/u', $tag) === 1, 404);

        $key = ['user_id' => $request->user()->id, 'tag' => $tag];

        if (DB::table('tag_follows')->where($key)->delete() > 0) {
            return back()->toast("Vous ne suivez plus #{$tag}.");
        }

        DB::table('tag_follows')->insert([...$key, 'created_at' => now(), 'updated_at' => now()]);

        return back()->toast("Vous suivez #{$tag}.");
    }
}
