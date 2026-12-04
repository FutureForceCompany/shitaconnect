<?php

namespace App\Http\Controllers;

use App\Enums\Availability;
use App\Enums\Profession;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Skill;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Support\ProfileCompletion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The member's own professional profile (headline, experience, education).
 * Account settings (email, password, 2FA) stay under /settings.
 */
class MyProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('members/Edit', [
            'profile' => [
                'headline' => $user->headline,
                'profession' => $user->profession->value,
                'specialty' => $user->specialty,
                'city' => $user->city,
                'phone' => $user->phone,
                'bio' => $user->bio,
                'avatar' => $user->avatar,
                'cover' => $user->cover,
                'availability' => $user->availability?->value,
            ],
            'availabilities' => Availability::options(),
            'professions' => Profession::options(),
            'skills' => $user->skills->map(fn (Skill $s): array => ['id' => $s->id, 'name' => $s->name])->all(),
            'experiences' => $user->experiences->map(fn (Experience $e): array => MemberController::experience($e))->all(),
            'educations' => $user->educations->map(fn (Education $e): array => MemberController::education($e))->all(),
            'completion' => ProfileCompletion::for($user),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'headline' => ['nullable', 'string', 'max:160'],
            'profession' => ['required', Rule::enum(Profession::class)],
            'specialty' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', Rule::exists('cities', 'name')],
            'phone' => ['nullable', 'string', 'max:30'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'availability' => ['nullable', Rule::enum(Availability::class)],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'cover' => ['nullable', 'image', 'max:4096'],
            'remove_cover' => ['nullable', 'boolean'],
        ]);

        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $data['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }

        if ($user->cover_path && ($request->hasFile('cover') || $request->boolean('remove_cover'))) {
            Storage::disk('public')->delete($user->cover_path);
            $data['cover_path'] = null;
        }

        if ($request->hasFile('cover')) {
            $data['cover_path'] = $request->file('cover')->store('covers', 'public');
        }

        unset($data['avatar'], $data['cover'], $data['remove_cover']);
        $user->update($data);

        return back()->toast('Profil mis à jour.');
    }

    public function storeExperience(Request $request): RedirectResponse
    {
        $request->user()->experiences()->create($this->experienceData($request));

        return back()->toast('Expérience ajoutée.');
    }

    public function updateExperience(Request $request, Experience $experience): RedirectResponse
    {
        abort_unless($experience->user_id === $request->user()->id, 403);
        $experience->update($this->experienceData($request));

        return back()->toast('Expérience mise à jour.');
    }

    public function destroyExperience(Request $request, Experience $experience): RedirectResponse
    {
        abort_unless($experience->user_id === $request->user()->id, 403);
        $experience->delete();

        return back()->toast('Expérience supprimée.');
    }

    public function storeEducation(Request $request): RedirectResponse
    {
        $request->user()->educations()->create($this->educationData($request));

        return back()->toast('Formation ajoutée.');
    }

    public function updateEducation(Request $request, Education $education): RedirectResponse
    {
        abort_unless($education->user_id === $request->user()->id, 403);
        $education->update($this->educationData($request));

        return back()->toast('Formation mise à jour.');
    }

    public function destroyEducation(Request $request, Education $education): RedirectResponse
    {
        abort_unless($education->user_id === $request->user()->id, 403);
        $education->delete();

        return back()->toast('Formation supprimée.');
    }

    public function storeSkill(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate(['name' => ['required', 'string', 'min:2', 'max:60']]);

        abort_if($user->skills()->count() >= 30, 422, 'Vous pouvez afficher 30 compétences au maximum.');

        $user->skills()->firstOrCreate(['name' => trim($data['name'])]);

        return back();
    }

    public function destroySkill(Request $request, Skill $skill): RedirectResponse
    {
        abort_unless($skill->user_id === $request->user()->id, 403);
        $skill->delete();

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function experienceData(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'organization_name' => ['required', 'string', 'max:160'],
            'city' => ['nullable', 'string', 'max:120'],
            'started_on' => ['required', 'date', 'before_or_equal:today'],
            'ended_on' => ['nullable', 'date', 'after_or_equal:started_on'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function educationData(Request $request): array
    {
        return $request->validate([
            'school' => ['required', 'string', 'max:160'],
            'degree' => ['required', 'string', 'max:160'],
            'field' => ['nullable', 'string', 'max:160'],
            'start_year' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'end_year' => ['nullable', 'integer', 'min:1950', 'max:2100', 'gte:start_year'],
        ]);
    }

    /**
     * Vouch for (or stop vouching for) a skill of a connection.
     */
    public function endorse(Request $request, Skill $skill): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $owner = User::query()->findOrFail($skill->user_id);

        abort_unless($user->isConnectedTo($owner), 403, 'Vous ne pouvez recommander que vos relations.');

        $changes = $skill->endorsers()->toggle($user->id);

        if ($changes['attached'] !== []) {
            $owner->notify(new ActivityNotification(
                'skill_endorsed',
                "{$user->name} a recommandé votre compétence « {$skill->name} ».",
                route('members.show', $owner, absolute: false),
                $user,
            ));
        }

        return back();
    }
}
