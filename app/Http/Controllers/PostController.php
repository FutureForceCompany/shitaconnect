<?php

namespace App\Http\Controllers;

use App\Enums\Reaction;
use App\Models\Comment;
use App\Models\Organization;
use App\Models\Post;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PostController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'max:4096'],
            'organization_id' => ['nullable', 'integer'],
        ]);

        $organizationId = null;

        if (! empty($data['organization_id'])) {
            $organization = Organization::query()->approved()->findOrFail((int) $data['organization_id']);
            abort_unless($organization->isAdministeredBy($user), 403);
            $organizationId = $organization->id;
        }

        $user->posts()->create([
            'body' => $data['body'],
            'organization_id' => $organizationId,
            'image_path' => $request->file('image')?->store('posts', 'public'),
        ]);

        return back()->toast('Publication partagée.');
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        abort_unless($post->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'body' => [$post->is_repost ? 'nullable' : 'required', 'string', 'max:5000'],
        ]);

        $post->update(['body' => $data['body'] ?? '', 'edited_at' => now()]);

        return back()->toast('Publication modifiée.');
    }

    public function destroy(Request $request, Post $post): RedirectResponse
    {
        abort_unless($post->user_id === $request->user()->id || $request->user()->is_admin, 403);

        if ($post->image_path) {
            Storage::disk('public')->delete($post->image_path);
        }

        $post->delete();

        return back()->toast('Publication supprimée.');
    }

    /**
     * Sets the member's reaction. Sending the reaction already set removes it.
     */
    public function like(Request $request, Post $post): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate(['reaction' => ['nullable', Rule::enum(Reaction::class)]]);
        $reaction = $data['reaction'] ?? Reaction::Like->value;

        $current = $post->likers()->whereKey($user->id)->first()?->getRelationValue('pivot')?->getAttribute('reaction');

        if ($current === $reaction) {
            $post->likers()->detach($user->id);

            return back();
        }

        $post->likers()->syncWithoutDetaching([$user->id => ['reaction' => $reaction]]);

        if ($current === null && $post->user_id !== $user->id) {
            $post->author->notify(new ActivityNotification(
                'post_liked',
                "{$user->name} a réagi à votre publication.",
                route('posts.show', $post, absolute: false),
                $user,
            ));
        }

        return back();
    }

    /**
     * Repost into the member's own feed, with an optional comment. Reposting
     * a repost points to the original.
     */
    public function share(Request $request, Post $post): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate(['body' => ['nullable', 'string', 'max:5000']]);

        $original = $post->sharedPost ?? $post;

        $user->posts()->create(['body' => $data['body'] ?? '', 'shared_post_id' => $original->id, 'is_repost' => true]);

        if ($original->user_id !== $user->id) {
            $original->author->notify(new ActivityNotification(
                'post_shared',
                "{$user->name} a republié votre publication.",
                route('posts.show', $original, absolute: false),
                $user,
            ));
        }

        return back()->toast('Publication republiée.');
    }

    public function comment(Request $request, Post $post): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $post->comments()->create(['user_id' => $user->id, 'body' => $data['body']]);

        if ($post->user_id !== $user->id) {
            $post->author->notify(new ActivityNotification(
                'post_commented',
                "{$user->name} a commenté votre publication : « ".Str::limit($data['body'], 80).' »',
                route('posts.show', $post, absolute: false),
                $user,
            ));
        }

        return back();
    }

    public function destroyComment(Request $request, Comment $comment): RedirectResponse
    {
        abort_unless($comment->user_id === $request->user()->id || $request->user()->is_admin, 403);

        $comment->delete();

        return back();
    }
}
