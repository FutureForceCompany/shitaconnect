<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Organization;
use App\Models\Post;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $post->update(['body' => $data['body'], 'edited_at' => now()]);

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

    public function like(Request $request, Post $post): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $changes = $post->likers()->toggle($user->id);

        if ($changes['attached'] !== [] && $post->user_id !== $user->id) {
            $post->author->notify(new ActivityNotification(
                'post_liked',
                "{$user->name} a aimé votre publication.",
                route('posts.show', $post, absolute: false),
                $user,
            ));
        }

        return back();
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
