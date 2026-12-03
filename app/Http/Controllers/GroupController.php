<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Group;
use App\Models\Post;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Support\PostFeed;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GroupController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $search = Str::lower(trim((string) $request->query('q')));

        $mine = Group::query()->whereIn('id', $user->groupIds())->withCount('members')->orderBy('name')->get();

        $discover = Group::query()->whereNotIn('id', $user->groupIds())->withCount('members')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereRaw('lower(name) like ?', ["%{$search}%"])
                ->orWhereRaw('lower(description) like ?', ["%{$search}%"])))
            ->orderByDesc('members_count')->orderBy('name')->simplePaginate(20)->withQueryString();

        return Inertia::render('groups/Index', [
            'mine' => $mine->map(fn (Group $g): array => Present::group($g))->all(),
            'discover' => array_map(fn (Group $g): array => Present::group($g), $discover->items()),
            'nextPageUrl' => $discover->nextPageUrl(),
            'previousPageUrl' => $discover->previousPageUrl(),
            'filters' => ['q' => trim((string) $request->query('q'))],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('groups/Form', ['group' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $this->validated($request);

        $group = Group::query()->create([
            ...$data,
            'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(5)),
            'created_by' => $user->id,
        ]);
        $group->people()->attach($user->id, ['role' => Group::ADMIN, 'status' => Group::ACTIVE]);

        return redirect()->route('groups.show', $group)->toast('Groupe créé.');
    }

    public function show(Request $request, Group $group): Response
    {
        /** @var User $user */
        $user = $request->user();

        $group->loadCount('members');
        $standing = $group->standingOf($user);
        $isMember = in_array($standing, [Group::MEMBER, Group::ADMIN], true);
        $isAdmin = $standing === Group::ADMIN;

        // Discussions, members and events are only sent to the members.
        $posts = $isMember ? PostFeed::query($user)->where('group_id', $group->id)->simplePaginate(15) : null;

        return Inertia::render('groups/Show', [
            'group' => [...Present::group($group), 'rules' => $group->rules],
            'standing' => $standing,
            'posts' => $posts ? array_map(fn (Post $post): array => Present::post($post, $user), $posts->items()) : null,
            'nextPageUrl' => $posts?->nextPageUrl(),
            'previousPageUrl' => $posts?->previousPageUrl(),
            'members' => $isMember
                ? $group->members()->approved()->orderByPivot('role')->orderBy('name')->limit(100)->get()
                    ->map(fn (User $u): array => [
                        ...Present::member($u),
                        'is_admin' => $u->getRelationValue('pivot')->getAttribute('role') === Group::ADMIN,
                    ])->all()
                : null,
            'requests' => $isAdmin
                ? $group->requests()->approved()->get()->map(fn (User $u): array => Present::member($u))->all()
                : null,
            'events' => $isMember
                ? $group->events()->upcoming()->visibleTo($user)->with(['organizer', 'organization', 'group'])
                    ->withCount('attendees')->orderBy('starts_at')->limit(5)->get()
                    ->map(fn (Event $e): array => Present::event($e))->all()
                : null,
        ]);
    }

    public function edit(Request $request, Group $group): Response
    {
        abort_unless($group->isAdministeredBy($request->user()), 403);

        return Inertia::render('groups/Form', [
            'group' => [
                'slug' => $group->slug,
                'name' => $group->name,
                'description' => $group->description,
                'rules' => $group->rules,
                'visibility' => $group->visibility,
            ],
        ]);
    }

    public function update(Request $request, Group $group): RedirectResponse
    {
        abort_unless($group->isAdministeredBy($request->user()), 403);

        $group->update($this->validated($request));

        return redirect()->route('groups.show', $group)->toast('Groupe mis à jour.');
    }

    public function destroy(Request $request, Group $group): RedirectResponse
    {
        abort_unless($group->isAdministeredBy($request->user()) || $request->user()->is_admin, 403);

        $group->delete();

        return redirect()->route('groups.index')->toast('Groupe supprimé.');
    }

    /**
     * Open group: the member is in at once. Closed group: a request is sent
     * to the administrators.
     */
    public function join(Request $request, Group $group): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($group->standingOf($user) !== null) {
            return back();
        }

        if ($group->visibility === Group::OPEN) {
            $group->people()->attach($user->id, ['role' => Group::MEMBER, 'status' => Group::ACTIVE]);

            return back()->toast("Vous avez rejoint {$group->name}.");
        }

        $group->people()->attach($user->id, ['role' => Group::MEMBER, 'status' => Group::PENDING]);

        foreach ($group->admins as $admin) {
            $admin->notify(new ActivityNotification(
                'group_request',
                "{$user->name} demande à rejoindre le groupe {$group->name}.",
                route('groups.show', $group, absolute: false),
                $user,
            ));
        }

        return back()->toast('Demande envoyée aux administrateurs du groupe.');
    }

    /**
     * Leave the group, or withdraw a pending request.
     */
    public function leave(Request $request, Group $group): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($group->standingOf($user) === Group::ADMIN && $group->admins()->count() === 1 && $group->members()->count() > 1) {
            return back()->withErrors(['group' => 'Nommez un autre administrateur avant de quitter le groupe.']);
        }

        $group->people()->detach($user->id);

        // An empty group has no reason to stay.
        if ($group->members()->count() === 0) {
            $group->delete();

            return redirect()->route('groups.index')->toast('Vous avez quitté le groupe ; il a été supprimé car il était vide.');
        }

        return redirect()->route('groups.index')->toast("Vous avez quitté {$group->name}.");
    }

    public function approve(Request $request, Group $group, User $user): RedirectResponse
    {
        abort_unless($group->isAdministeredBy($request->user()), 403);
        abort_unless($group->standingOf($user) === Group::PENDING, 404);

        $group->people()->updateExistingPivot($user->id, ['status' => Group::ACTIVE]);

        $user->notify(new ActivityNotification(
            'group_joined',
            "Votre demande pour rejoindre {$group->name} a été acceptée.",
            route('groups.show', $group, absolute: false),
            $request->user(),
        ));

        return back()->toast("{$user->name} a rejoint le groupe.");
    }

    /**
     * Decline a request or remove a member.
     */
    public function remove(Request $request, Group $group, User $user): RedirectResponse
    {
        abort_unless($group->isAdministeredBy($request->user()), 403);
        abort_if($user->is($request->user()), 422, 'Utilisez « Quitter le groupe ».');

        $group->people()->detach($user->id);

        return back()->toast("{$user->name} ne fait plus partie du groupe.");
    }

    /**
     * Give or take back the administrator role.
     */
    public function role(Request $request, Group $group, User $user): RedirectResponse
    {
        abort_unless($group->isAdministeredBy($request->user()), 403);
        abort_unless($group->hasMember($user), 404);

        $data = $request->validate(['role' => ['required', Rule::in([Group::ADMIN, Group::MEMBER])]]);

        if ($data['role'] === Group::MEMBER && $group->admins()->count() === 1 && $group->isAdministeredBy($user)) {
            return back()->withErrors(['group' => 'Un groupe garde au moins un administrateur.']);
        }

        $group->people()->updateExistingPivot($user->id, ['role' => $data['role']]);

        return back()->toast('Rôle mis à jour.');
    }

    /**
     * @return array{name: string, description: string, rules: string|null, visibility: string}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:2000'],
            'rules' => ['nullable', 'string', 'max:3000'],
            'visibility' => ['required', Rule::in([Group::OPEN, Group::CLOSED])],
        ]);
    }
}
