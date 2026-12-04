<?php

namespace App\Http\Controllers;

use App\Enums\ContractType;
use App\Enums\Profession;
use App\Models\JobApplication;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Models\SavedItem;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class JobController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $profession = Profession::tryFrom((string) $request->query('profession'));
        $contract = ContractType::tryFrom((string) $request->query('contract'));
        $city = trim((string) $request->query('city'));

        $jobs = JobOffer::query()->open()->with('organization')
            ->whereHas('organization', fn ($q) => $q->approved())
            ->when($profession, fn ($q) => $q->where('profession', $profession->value))
            ->when($contract, fn ($q) => $q->where('contract_type', $contract->value))
            ->when($city !== '', fn ($q) => $q->whereRaw('lower(city) like ?', ['%'.Str::lower($city).'%']))
            ->latest()->simplePaginate(20)->withQueryString();

        return Inertia::render('jobs/Index', [
            'jobs' => array_map(fn (JobOffer $job): array => Present::job($job), $jobs->items()),
            'nextPageUrl' => $jobs->nextPageUrl(),
            'previousPageUrl' => $jobs->previousPageUrl(),
            'professions' => Profession::options(),
            'contractTypes' => ContractType::options(),
            'filters' => ['profession' => $profession?->value, 'contract' => $contract?->value, 'city' => $city],
            'canPublish' => $user->administeredOrganizations()->approved()->exists(),
        ]);
    }

    public function create(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $organizations = $user->administeredOrganizations()->approved()->get();
        abort_if($organizations->isEmpty(), 403, 'Seuls les administrateurs d’une page vérifiée peuvent publier une offre.');

        return Inertia::render('jobs/Form', [
            'job' => null,
            'organizations' => $organizations->map(fn (Organization $o): array => Present::organization($o))->all(),
            'professions' => Profession::options(),
            'contractTypes' => ContractType::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'organization_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:160'],
            'contract_type' => ['required', Rule::enum(ContractType::class)],
            'profession' => ['nullable', Rule::enum(Profession::class)],
            'city' => ['nullable', 'string', Rule::exists('cities', 'name')],
            'description' => ['required', 'string', 'max:8000'],
            'closes_on' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $organization = Organization::query()->approved()->findOrFail((int) $data['organization_id']);
        abort_unless($organization->isAdministeredBy($user), 403);

        $job = $organization->jobOffers()->create([...$data, 'user_id' => $user->id]);

        return redirect()->route('jobs.show', $job)->toast('Offre publiée.');
    }

    /**
     * Applications the member sent and offers of the pages they administer.
     */
    public function mine(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $applications = JobApplication::query()->where('user_id', $user->id)
            ->with('jobOffer.organization')->latest()->get();

        $offers = JobOffer::query()
            ->whereIn('organization_id', $user->administeredOrganizations()->pluck('organizations.id'))
            ->with('organization')->withCount('applications')->latest()->get();

        return Inertia::render('jobs/Mine', [
            'applications' => $applications->map(fn (JobApplication $a): array => [
                'id' => $a->id,
                'created_at' => $a->created_at->toIso8601String(),
                'job' => Present::job($a->jobOffer),
            ])->all(),
            'offers' => $offers->map(fn (JobOffer $job): array => [
                ...Present::job($job),
                'applications_count' => (int) $job->getAttribute('applications_count'),
            ])->all(),
        ]);
    }

    public function edit(Request $request, JobOffer $job): Response
    {
        abort_unless($job->organization->isAdministeredBy($request->user()), 403);

        return Inertia::render('jobs/Form', [
            'job' => [
                'id' => $job->id,
                'organization_id' => $job->organization_id,
                'title' => $job->title,
                'contract_type' => $job->contract_type->value,
                'profession' => $job->profession?->value,
                'city' => $job->city,
                'description' => $job->description,
                'closes_on' => $job->closes_on?->toDateString(),
            ],
            'organizations' => [Present::organization($job->organization)],
            'professions' => Profession::options(),
            'contractTypes' => ContractType::options(),
        ]);
    }

    public function update(Request $request, JobOffer $job): RedirectResponse
    {
        abort_unless($job->organization->isAdministeredBy($request->user()), 403);

        $job->update($request->validate([
            'title' => ['required', 'string', 'max:160'],
            'contract_type' => ['required', Rule::enum(ContractType::class)],
            'profession' => ['nullable', Rule::enum(Profession::class)],
            'city' => ['nullable', 'string', Rule::exists('cities', 'name')],
            'description' => ['required', 'string', 'max:8000'],
            'closes_on' => ['nullable', 'date'],
        ]));

        return redirect()->route('jobs.show', $job)->toast('Offre mise à jour.');
    }

    public function reopen(Request $request, JobOffer $job): RedirectResponse
    {
        abort_unless($job->organization->isAdministeredBy($request->user()), 403);

        $job->update([
            'status' => JobOffer::OPEN,
            'closes_on' => $job->closes_on?->endOfDay()->isPast() ? null : $job->closes_on,
        ]);

        return back()->toast('Offre rouverte.');
    }

    public function withdraw(Request $request, JobOffer $job): RedirectResponse
    {
        $job->applications()->where('user_id', $request->user()->id)->delete();

        return back()->toast('Candidature retirée.');
    }

    public function show(Request $request, JobOffer $job): Response
    {
        /** @var User $user */
        $user = $request->user();
        $job->load('organization');

        $isAdmin = $job->organization->isAdministeredBy($user);
        abort_unless($job->organization->isVisibleTo($user), 404);

        return Inertia::render('jobs/Show', [
            'job' => Present::job($job),
            'isAdmin' => $isAdmin,
            'isSaved' => in_array($job->id, $user->savedIds(SavedItem::JOB), true),
            'hasApplied' => $job->applications()->where('user_id', $user->id)->exists(),
            // Applications are only ever sent to the page administrators.
            'applications' => $isAdmin
                ? $job->applications()->with('applicant')->latest()->get()
                    ->map(fn (JobApplication $a): array => [
                        'id' => $a->id,
                        'message' => $a->message,
                        'created_at' => $a->created_at->toIso8601String(),
                        'applicant' => Present::member($a->applicant),
                    ])->all()
                : null,
        ]);
    }

    public function close(Request $request, JobOffer $job): RedirectResponse
    {
        abort_unless($job->organization->isAdministeredBy($request->user()), 403);

        $job->update(['status' => JobOffer::CLOSED]);

        return back()->toast('Offre clôturée.');
    }

    public function apply(Request $request, JobOffer $job): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($job->isOpen(), 422, 'Cette offre est clôturée.');
        abort_if($job->organization->isAdministeredBy($user), 403, 'Vous administrez cette page.');

        $data = $request->validate(['message' => ['nullable', 'string', 'max:3000']]);

        $application = $job->applications()->firstOrCreate(['user_id' => $user->id], ['message' => $data['message'] ?? null]);

        if ($application->wasRecentlyCreated) {
            foreach ($job->organization->admins as $admin) {
                $admin->notify(new ActivityNotification(
                    'application_received',
                    "{$user->name} a postulé à l’offre « {$job->title} ».",
                    route('jobs.show', $job, absolute: false),
                    $user,
                ));
            }
        }

        return back()->toast('Candidature envoyée.');
    }
}
