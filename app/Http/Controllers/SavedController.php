<?php

namespace App\Http\Controllers;

use App\Models\JobOffer;
use App\Models\Post;
use App\Models\SavedItem;
use App\Models\User;
use App\Support\PostFeed;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SavedController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $postIds = $user->savedIds(SavedItem::POST);
        $jobIds = $user->savedIds(SavedItem::JOB);

        $posts = PostFeed::query($user)->whereIn('id', $postIds)->get()
            ->sortBy(fn (Post $post) => array_search($post->id, $postIds, true));

        $jobs = JobOffer::query()->with('organization')->whereIn('id', $jobIds)->get()
            ->sortBy(fn (JobOffer $job) => array_search($job->id, $jobIds, true));

        return Inertia::render('saved/Index', [
            'posts' => $posts->map(fn (Post $post): array => Present::post($post, $user))->values()->all(),
            'jobs' => $jobs->map(fn (JobOffer $job): array => Present::job($job))->values()->all(),
        ]);
    }

    /**
     * Saves a post or a job offer for later, or removes it when already saved.
     */
    public function toggle(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'item_type' => ['required', Rule::in([SavedItem::POST, SavedItem::JOB])],
            'item_id' => ['required', 'integer'],
        ]);

        // The item must exist and be visible to the member.
        $data['item_type'] === SavedItem::POST
            ? PostFeed::query($user)->findOrFail((int) $data['item_id'])
            : JobOffer::query()->findOrFail((int) $data['item_id']);

        $key = ['user_id' => $user->id, 'item_type' => $data['item_type'], 'item_id' => (int) $data['item_id']];

        if (SavedItem::query()->where($key)->delete() > 0) {
            return back()->toast('Retiré de vos éléments enregistrés.');
        }

        SavedItem::query()->create($key);

        return back()->toast('Enregistré.');
    }
}
