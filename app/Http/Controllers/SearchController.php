<?php

namespace App\Http\Controllers;

use App\Enums\Profession;
use App\Models\Organization;
use App\Models\User;
use App\Support\Present;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function index(Request $request): Response
    {
        $search = Str::lower(trim((string) $request->query('q')));
        $profession = Profession::tryFrom((string) $request->query('profession'));
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';

        $members = [];
        $organizations = [];

        if ($search !== '' || $profession !== null) {
            $members = User::query()->approved()
                ->when($profession, fn ($q) => $q->where('profession', $profession->value))
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->whereRaw('lower(name) like ?', [$like])
                    ->orWhereRaw('lower(headline) like ?', [$like])
                    ->orWhereRaw('lower(specialty) like ?', [$like])
                    ->orWhereRaw('lower(city) like ?', [$like])))
                ->orderBy('name')->limit(30)->get()
                ->map(fn (User $u): array => Present::member($u))->all();
        }

        if ($search !== '') {
            $organizations = Organization::query()->approved()->withCount('followers')
                ->where(fn ($w) => $w
                    ->whereRaw('lower(name) like ?', [$like])
                    ->orWhereRaw('lower(city) like ?', [$like]))
                ->orderBy('name')->limit(20)->get()
                ->map(fn (Organization $o): array => Present::organization($o))->all();
        }

        return Inertia::render('search/Index', [
            'filters' => ['q' => trim((string) $request->query('q')), 'profession' => $profession?->value],
            'professions' => Profession::options(),
            'members' => $members,
            'organizations' => $organizations,
        ]);
    }
}
