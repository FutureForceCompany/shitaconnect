<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ModerationController extends Controller
{
    public function index(): Response
    {
        $reports = Report::query()->where('status', Report::OPEN)->with('reporter')->oldest()->limit(100)->get();

        return Inertia::render('admin/Reports', [
            'reports' => $reports->map(function (Report $report): array {
                $target = $report->target();

                return [
                    'id' => $report->id,
                    'target_type' => $report->target_type,
                    'reason' => $report->reason->label(),
                    'details' => $report->details,
                    'created_at' => $report->created_at->toIso8601String(),
                    'reporter' => Present::member($report->reporter),
                    'target' => match (true) {
                        $target instanceof Post => ['excerpt' => Str::limit($target->body, 400), 'author' => Present::member($target->author), 'url' => route('posts.show', $target, absolute: false)],
                        $target instanceof Comment => ['excerpt' => Str::limit($target->body, 400), 'author' => Present::member($target->author), 'url' => route('posts.show', $target->post_id, absolute: false)],
                        $target instanceof User => ['excerpt' => null, 'author' => Present::member($target), 'url' => route('members.show', $target, absolute: false)],
                        default => null,
                    },
                ];
            })->all(),
        ]);
    }

    /**
     * dismiss: nothing wrong. remove: delete the post or comment.
     * suspend: suspend the author (or the reported member).
     */
    public function resolve(Request $request, Report $report): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $data = $request->validate(['action' => ['required', Rule::in(['dismiss', 'remove', 'suspend'])]]);

        abort_unless($report->status === Report::OPEN, 422);

        $target = $report->target();
        $resolution = 'Classé sans suite';

        if ($data['action'] === 'remove' && ($target instanceof Post || $target instanceof Comment)) {
            if ($target instanceof Post && $target->image_path) {
                Storage::disk('public')->delete($target->image_path);
            }
            $target->delete();
            $resolution = 'Contenu supprimé';
        }

        if ($data['action'] === 'suspend' && $target !== null) {
            $member = $target instanceof User ? $target : $target->author;
            abort_if($member->is_admin, 422, 'Un administrateur ne peut pas être suspendu.');

            $member->forceFill([
                'status' => AccountStatus::Suspended,
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
                'rejection_reason' => 'Suite à un signalement : '.$report->reason->label(),
            ])->save();
            $resolution = 'Membre suspendu';
        }

        // Every open report about the same target is settled by this decision.
        Report::query()
            ->where('status', Report::OPEN)
            ->where('target_type', $report->target_type)
            ->where('target_id', $report->target_id)
            ->update([
                'status' => $data['action'] === 'dismiss' ? Report::DISMISSED : Report::RESOLVED,
                'resolution' => $resolution,
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
            ]);

        return back()->toast("Signalement traité : {$resolution}.");
    }
}
