<?php

namespace App\Http\Controllers;

use App\Enums\ReportReason;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    /**
     * Any member can flag a post, a comment or a profile to the Shita team.
     */
    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'target_type' => ['required', Rule::in(array_keys(Report::TARGETS))],
            'target_id' => ['required', 'integer'],
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);

        $class = Report::TARGETS[$data['target_type']];
        abort_unless($class::query()->whereKey((int) $data['target_id'])->exists(), 404);
        abort_if($data['target_type'] === 'member' && (int) $data['target_id'] === $user->id, 422);

        // One open report per member and target: repeating it changes nothing.
        Report::firstOrCreate([
            'reporter_id' => $user->id,
            'target_type' => $data['target_type'],
            'target_id' => (int) $data['target_id'],
            'status' => Report::OPEN,
        ], [
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
        ]);

        return back()->toast('Signalement transmis à l’équipe Shita. Merci.');
    }
}
