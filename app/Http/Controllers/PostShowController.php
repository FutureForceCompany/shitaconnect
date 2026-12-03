<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\PostFeed;
use App\Support\Present;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PostShowController extends Controller
{
    public function __invoke(Request $request, int $post): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('posts/Show', [
            'post' => Present::post(PostFeed::query($user)->findOrFail($post), $user),
        ]);
    }
}
