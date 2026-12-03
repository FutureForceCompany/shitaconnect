<?php

namespace App\Http\Controllers;

use App\Enums\Reaction;
use App\Models\Comment;
use App\Models\Organization;
use App\Models\Poll;
use App\Models\PollVote;
use App\Models\Post;
use App\Models\PostMedia;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Support\Mentions;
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
            'images' => ['nullable', 'array', 'max:4'],
            'images.*' => ['image', 'max:4096'],
            'document' => ['nullable', 'file', 'mimes:pdf', 'max:10240', 'prohibits:images'],
            'mentions' => ['nullable', 'array', 'max:20'],
            'mentions.*' => ['integer'],
            'poll_options' => ['nullable', 'array', 'min:2', 'max:4', 'prohibits:images,document'],
            'poll_options.*' => ['required', 'string', 'max:80', 'distinct'],
            'poll_days' => ['nullable', 'required_with:poll_options', 'integer', Rule::in([1, 3, 7, 14])],
            'organization_id' => ['nullable', 'integer'],
            'group_id' => ['nullable', 'integer'],
        ]);

        $groupId = null;

        if (! empty($data['group_id'])) {
            abort_unless(in_array((int) $data['group_id'], $user->groupIds(), true), 403);
            $groupId = (int) $data['group_id'];
            // Inside a group, members speak in their own name.
            $data['organization_id'] = null;
        }

        $organizationId = null;

        if (! empty($data['organization_id'])) {
            $organization = Organization::query()->approved()->findOrFail((int) $data['organization_id']);
            abort_unless($organization->isAdministeredBy($user), 403);
            $organizationId = $organization->id;
        }

        $post = $user->posts()->create([
            'body' => $data['body'],
            'organization_id' => $organizationId,
            'group_id' => $groupId,
        ]);

        foreach (array_values($request->file('images', [])) as $position => $image) {
            $post->media()->create([
                'kind' => PostMedia::IMAGE, 'path' => $image->store('posts', 'public'), 'position' => $position,
            ]);
        }

        if ($document = $request->file('document')) {
            $post->media()->create([
                'kind' => PostMedia::DOCUMENT, 'path' => $document->store('documents', 'public'),
                'name' => Str::limit($document->getClientOriginalName(), 120, ''), 'size' => $document->getSize(),
            ]);
        }

        if (! empty($data['poll_options'])) {
            $poll = $post->poll()->create(['closes_at' => now()->addDays((int) $data['poll_days'])]);

            foreach (array_values($data['poll_options']) as $position => $label) {
                $poll->options()->create(['label' => $label, 'position' => $position]);
            }
        }

        Mentions::sync($post, $data['mentions'] ?? [], $user);

        return back()->toast('Publication partagée.');
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        abort_unless($post->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'body' => [$post->is_repost ? 'nullable' : 'required', 'string', 'max:5000'],
            'mentions' => ['nullable', 'array', 'max:20'],
            'mentions.*' => ['integer'],
        ]);

        $post->update(['body' => $data['body'] ?? '', 'edited_at' => now()]);

        // Members already mentioned stay mentioned as long as their name is in the text.
        Mentions::sync($post, [...$post->mentionedUsers()->pluck('users.id')->all(), ...($data['mentions'] ?? [])], $request->user());

        return back()->toast('Publication modifiée.');
    }

    public function destroy(Request $request, Post $post): RedirectResponse
    {
        abort_unless($post->user_id === $request->user()->id || $request->user()->is_admin, 403);

        $post->deleteFiles();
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

        abort_unless($post->isVisibleTo($user), 404);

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

        abort_unless($post->isVisibleTo($user), 404);
        // What is said in a group stays in the group.
        abort_if($post->group_id !== null, 403, 'Une publication de groupe ne peut pas être republiée.');

        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:5000'],
            'mentions' => ['nullable', 'array', 'max:20'],
            'mentions.*' => ['integer'],
        ]);

        $original = $post->sharedPost ?? $post;

        $repost = $user->posts()->create(['body' => $data['body'] ?? '', 'shared_post_id' => $original->id, 'is_repost' => true]);
        Mentions::sync($repost, $data['mentions'] ?? [], $user);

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

        abort_unless($post->isVisibleTo($user), 404);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'parent_id' => ['nullable', 'integer'],
            'image' => ['nullable', 'image', 'max:4096'],
            'mentions' => ['nullable', 'array', 'max:20'],
            'mentions.*' => ['integer'],
        ]);

        $parent = null;

        if (! empty($data['parent_id'])) {
            $parent = $post->comments()->findOrFail((int) $data['parent_id']);
            // Replying to a reply continues the same thread.
            $parent = $parent->parent_id ? $post->comments()->findOrFail($parent->parent_id) : $parent;
        }

        $comment = $post->comments()->create([
            'user_id' => $user->id, 'body' => $data['body'], 'parent_id' => $parent?->id,
            'image_path' => $request->file('image')?->store('comments', 'public'),
        ]);
        Mentions::sync($comment, $data['mentions'] ?? [], $user);

        $excerpt = Str::limit($data['body'], 80);
        $url = route('posts.show', $post, absolute: false);

        if ($parent !== null && $parent->user_id !== $user->id) {
            $parent->author->notify(new ActivityNotification(
                'comment_replied', "{$user->name} a répondu à votre commentaire : « {$excerpt} »", $url, $user,
            ));
        }

        if ($post->user_id !== $user->id && $post->user_id !== $parent?->user_id) {
            $post->author->notify(new ActivityNotification(
                'post_commented', "{$user->name} a commenté votre publication : « {$excerpt} »", $url, $user,
            ));
        }

        return back();
    }

    public function likeComment(Request $request, Comment $comment): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($comment->post->isVisibleTo($user), 404);

        $comment->likers()->toggle($user->id);

        return back();
    }

    public function destroyComment(Request $request, Comment $comment): RedirectResponse
    {
        abort_unless($comment->user_id === $request->user()->id || $request->user()->is_admin, 403);

        // Replies go with the comment: their images too.
        Storage::disk('public')->delete(Comment::query()->whereNotNull('image_path')
            ->where(fn ($q) => $q->where('id', $comment->id)->orWhere('parent_id', $comment->id))
            ->pluck('image_path')->all());
        $comment->delete();

        return back();
    }

    /**
     * One vote per member; voting again moves the vote.
     */
    public function vote(Request $request, Poll $poll): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($poll->post->isVisibleTo($user) && $poll->post->author->isApproved(), 404);
        abort_if($poll->isClosed(), 422, 'Ce sondage est terminé.');

        $data = $request->validate(['option_id' => ['required', 'integer']]);
        $option = $poll->options()->findOrFail((int) $data['option_id']);

        PollVote::query()->updateOrCreate(
            ['poll_id' => $poll->id, 'user_id' => $user->id],
            ['poll_option_id' => $option->id],
        );

        return back();
    }
}
