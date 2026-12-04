<?php

namespace App\Support\Demo;

use App\Enums\AccountStatus;
use App\Enums\Availability;
use App\Enums\Profession;
use App\Models\AdviceRequest;
use App\Models\Connection;
use App\Models\Conversation;
use App\Models\Event;
use App\Models\Group;
use App\Models\JobOffer;
use App\Models\Listing;
use App\Models\Organization;
use App\Models\Post;
use App\Models\Replacement;
use App\Models\Report;
use App\Models\SavedItem;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Support\Morocco;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Builds a lively, invented network (members, organisations, publications,
 * events, offers, messages…) to try the product the way real members use it.
 *
 * Every demo account lives under the DOMAIN e-mail domain, which is how the
 * whole set is found again and removed.
 */
class DemoNetwork
{
    public const DOMAIN = 'demo.shitaconnect.ma';

    private const FILES = 'demo';

    private const PALETTE = [
        ['#0F766E', '#14B8A6'], ['#1D4ED8', '#60A5FA'], ['#7C3AED', '#C4B5FD'], ['#BE185D', '#F472B6'], ['#B45309', '#FBBF24'],
        ['#047857', '#6EE7B7'], ['#0369A1', '#38BDF8'], ['#9F1239', '#FB7185'], ['#4338CA', '#A5B4FC'], ['#374151', '#9CA3AF'],
    ];

    /** @var list<User> */
    private array $members = [];

    /** @var list<Organization> */
    private array $organizations = [];

    /** @var list<Group> */
    private array $groups = [];

    /** @var list<Post> */
    private array $posts = [];

    /** @var array<int, list<int>> member id => ids of the members they are connected to */
    private array $network = [];

    /** @var array<string, true> */
    private array $usedNames = [];

    /** @var array<string, array{0: float, 1: float}> */
    private array $coordinates = [];

    private string $passwordHash = '';

    private CarbonImmutable $now;

    /**
     * @return array<string, string> e-mail => role, for the accounts to sign in with
     */
    public function build(int $members, string $password, int $seed = 2026): array
    {
        mt_srand($seed);
        $this->now = CarbonImmutable::now();
        $this->passwordHash = Hash::make($password);

        foreach (Morocco::regions() as $region) {
            foreach ($region['cities'] as $city) {
                $this->coordinates[$city['name']] = [$city['lat'], $city['lng']];
            }
        }

        // Announcement posts are written here with their own dates and wording.
        return Model::withoutEvents(fn (): array => DB::transaction(function () use ($members): array {
            $accounts = $this->namedAccounts();
            $this->crowd(max(0, $members - count($this->members)));
            $this->profiles();
            $this->organizations();
            $this->connections();
            $this->groups();
            $this->posts();
            $this->engagement();
            $this->events();
            $this->jobs();
            $this->services();
            $this->conversations();
            $this->waitingRoom();
            $this->notifications();

            return $accounts;
        }));
    }

    /**
     * Removes every demo account and what it created.
     */
    public static function purge(): int
    {
        $ids = User::query()->where('email', 'like', '%@'.self::DOMAIN)->pluck('id');

        if ($ids->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($ids): void {
            DB::table('notifications')->where('notifiable_type', (new User)->getMorphClass())->whereIn('notifiable_id', $ids)->delete();
            Report::query()->whereIn('reporter_id', $ids)->delete();
            Group::query()->whereIn('created_by', $ids)->delete();
            Organization::query()->whereIn('created_by', $ids)->delete();
            User::query()->whereIn('id', $ids)->delete();
        });

        Storage::disk('public')->deleteDirectory(self::FILES);

        return $ids->count();
    }

    public static function exists(): bool
    {
        return User::query()->where('email', 'like', '%@'.self::DOMAIN)->exists();
    }

    // ───────────────────────────── Members ─────────────────────────────

    /**
     * @return array<string, string>
     */
    private function namedAccounts(): array
    {
        $named = [
            ['admin', 'Équipe Shita', 'manager', null, 'Casablanca', 'Équipe de vérification ShitaConnect', 'Administrateur Shita'],
            ['medecin', 'Dr Salma Bennani', 'doctor', 'Dermatologie', 'Casablanca', 'Dermatologue · Cabinet Bennani', 'Médecin'],
            ['pharmacien', 'Youssef El Amrani', 'pharmacist', 'Officine', 'Rabat', 'Pharmacien titulaire · Pharmacie Al Amal', 'Pharmacien'],
            ['biologiste', 'Dr Nadia Tazi', 'biologist', 'Biologie médicale', 'Marrakech', 'Biologiste responsable · Laboratoire Atlas', 'Biologiste'],
            ['infirmier', 'Karim Idrissi', 'nurse', 'Anesthésie-réanimation', 'Casablanca', 'Infirmier anesthésiste · Clinique Al Azhar', 'Infirmier'],
            ['dentiste', 'Dr Hind Chraibi', 'dentist', 'Orthodontie', 'Tanger', 'Orthodontiste · Cabinet dentaire Sourire', 'Dentiste'],
            ['etudiant', 'Omar Lahlou', 'student', 'Médecine, 6ᵉ année', 'Fès', 'Externe · Faculté de médecine de Fès', 'Étudiant'],
            ['fournisseur', 'Rachid Benjelloun', 'manager', 'Achats hospitaliers', 'Casablanca', 'Directeur commercial · MediTech Équipements', 'Fournisseur'],
            ['directeur', 'Amina Kettani', 'manager', 'Direction d’établissement', 'Rabat', 'Directrice · Polyclinique Atlas', 'Directrice de clinique'],
        ];

        $accounts = [];

        foreach ($named as [$login, $name, $profession, $specialty, $city, $headline, $role]) {
            $email = "{$login}@".self::DOMAIN;
            $this->usedNames[$name] = true;
            $this->members[] = $this->member($name, $email, $profession, $specialty, $city, $headline, [
                'is_admin' => $login === 'admin',
                'created_at' => $this->now->subDays(200),
            ]);
            $accounts[$email] = $role;
        }

        $this->members[1]->forceFill([
            'bio' => 'Dermatologue libérale à Casablanca. Intérêt particulier pour la dermatologie pédiatrique, la dermatoscopie digitale et la télé-expertise. Maître de stage, toujours disponible pour un avis confraternel.',
            'availability' => Availability::Opportunities,
        ])->save();

        return $accounts;
    }

    private function crowd(int $count): void
    {
        $wheel = [];

        foreach (DemoContent::PROFESSIONS as $profession => [$weight]) {
            array_push($wheel, ...array_fill(0, $weight, $profession));
        }

        for ($i = 0; $i < $count; $i++) {
            $profession = $this->pick($wheel);
            [, $specialties, $titles] = DemoContent::PROFESSIONS[$profession];
            $female = $this->chance(52);
            $name = $this->uniqueName($female, in_array($profession, ['doctor', 'dentist'], true) || ($profession === 'biologist' && $this->chance(50)));
            $city = $this->pick(DemoContent::CITIES);
            $specialty = $this->pick($specialties);
            $title = $this->pick($titles);

            $this->members[] = $this->member($name, 'membre'.($i + 1).'@'.self::DOMAIN, $profession, $specialty, $city,
                $this->chance(35) ? "{$title} · ".$this->workplace($city) : "{$title} · {$city}", [
                    'bio' => $this->chance(65) ? strtr($this->pick(DemoContent::BIOS), [
                        '{title}' => $title, '{city}' => $city, '{specialty}' => $specialty, '{years}' => (string) mt_rand(3, 25),
                    ]) : null,
                    'availability' => $this->chance(22) ? $this->pick(Availability::cases()) : null,
                    'created_at' => $this->now->subDays(mt_rand(2, 180))->subMinutes(mt_rand(0, 1400)),
                ]);
        }
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function member(string $name, string $email, string $profession, ?string $specialty, string $city, string $headline, array $extra = []): User
    {
        $created = $extra['created_at'] ?? $this->now;
        $index = count($this->members);

        $user = new User;
        $user->forceFill([
            'name' => $name, 'email' => $email, 'password' => $this->passwordHash,
            'profession' => $profession, 'specialty' => $specialty, 'city' => $city, 'headline' => $headline,
            'license_number' => (string) mt_rand(100000000, 999999999),
            'status' => AccountStatus::Approved, 'reviewed_at' => $created, 'email_verified_at' => $created,
            'updated_at' => $created,
            ...$extra,
        ]);
        $user->avatar_path = $index < 9 || $this->chance(70) ? $this->avatar($name, $index) : null;
        $user->cover_path = $index < 9 || $this->chance(45) ? $this->cover($index) : null;
        $user->save();

        return $user;
    }

    private function uniqueName(bool $female, bool $doctor): string
    {
        do {
            $name = ($doctor ? 'Dr ' : '').$this->pick($female ? DemoContent::FEMALE_NAMES : DemoContent::MALE_NAMES).' '.$this->pick(DemoContent::LAST_NAMES);
        } while (isset($this->usedNames[$name]));

        $this->usedNames[$name] = true;

        return $name;
    }

    private function profiles(): void
    {
        $experiences = $educations = [];

        foreach ($this->members as $index => $user) {
            $profession = $user->profession->value;
            [, , $titles] = DemoContent::PROFESSIONS[$profession] ?? DemoContent::PROFESSIONS['manager'];
            $graduated = (int) $this->now->year - mt_rand(2, 28);
            $stamps = ['created_at' => $user->created_at, 'updated_at' => $user->created_at];

            $educations[] = ['user_id' => $user->id, 'school' => $this->pick(DemoContent::SCHOOLS), 'degree' => $this->pick(DemoContent::DEGREES[$profession] ?? ['Diplôme d’État']),
                'field' => $user->specialty, 'start_year' => $graduated - 6, 'end_year' => $graduated, ...$stamps];

            if ($this->chance(40)) {
                $educations[] = ['user_id' => $user->id, 'school' => $this->pick(DemoContent::SCHOOLS), 'degree' => $this->pick(DemoContent::EXTRA_DEGREES),
                    'field' => null, 'start_year' => $graduated + 1, 'end_year' => $graduated + 2, ...$stamps];
            }

            $start = CarbonImmutable::create($graduated, mt_rand(1, 12), 1);
            $steps = $profession === 'student' ? 1 : mt_rand(1, 3);

            for ($step = 0; $step < $steps && $start->lessThan($this->now->subMonths(6)); $step++) {
                $last = $step === $steps - 1;
                $end = $last ? null : $start->addMonths(mt_rand(14, 60));

                if ($end !== null && $end->greaterThan($this->now->subMonths(3))) {
                    $end = null;
                    $last = true;
                }

                $experiences[] = ['user_id' => $user->id, 'title' => $this->pick($titles), 'organization_name' => $this->workplace($user->city),
                    'city' => $user->city, 'started_on' => $start->toDateString(), 'ended_on' => $end?->toDateString(),
                    'description' => $this->chance(35) ? 'Activité clinique, encadrement des stagiaires et participation à la démarche qualité du service.' : null, ...$stamps];

                if ($last) {
                    break;
                }

                $start = $end->addMonth();
            }

            if ($index < 9 || $this->chance(70)) {
                foreach ($this->sample(DemoContent::SKILLS, mt_rand(2, 6)) as $name) {
                    $user->skills()->create(['name' => $name]);
                }
            }
        }

        // The demo doctor has a career that reads like a real one.
        $doctor = $this->members[1];
        $stamps = ['created_at' => $doctor->created_at, 'updated_at' => $doctor->created_at];
        $educations = array_values(array_filter($educations, fn (array $row): bool => $row['user_id'] !== $doctor->id));
        $experiences = array_values(array_filter($experiences, fn (array $row): bool => $row['user_id'] !== $doctor->id));
        array_push($educations,
            ['user_id' => $doctor->id, 'school' => 'Faculté de médecine et de pharmacie de Casablanca', 'degree' => 'Doctorat en médecine', 'field' => 'Médecine', 'start_year' => 2007, 'end_year' => 2014, ...$stamps],
            ['user_id' => $doctor->id, 'school' => 'Faculté de médecine et de pharmacie de Casablanca', 'degree' => 'Diplôme de spécialité médicale', 'field' => 'Dermatologie', 'start_year' => 2014, 'end_year' => 2019, ...$stamps],
            ['user_id' => $doctor->id, 'school' => 'Université Mohammed VI des sciences de la santé', 'degree' => 'Diplôme universitaire de dermatoscopie', 'field' => null, 'start_year' => 2020, 'end_year' => 2021, ...$stamps],
        );
        array_push($experiences,
            ['user_id' => $doctor->id, 'title' => 'Dermatologue libérale', 'organization_name' => 'Cabinet de dermatologie Dr Bennani', 'city' => 'Casablanca', 'started_on' => '2019-09-01', 'ended_on' => null,
                'description' => 'Dermatologie médicale et pédiatrique, dermatoscopie digitale, petite chirurgie cutanée.', ...$stamps],
            ['user_id' => $doctor->id, 'title' => 'Médecin résidente en dermatologie', 'organization_name' => 'CHU Casablanca', 'city' => 'Casablanca', 'started_on' => '2014-10-01', 'ended_on' => '2019-06-30',
                'description' => 'Consultations, hospitalisation et gardes. Encadrement des externes.', ...$stamps],
        );

        $this->bulk('educations', $educations);
        $this->bulk('experiences', $experiences);
    }

    private function workplace(string $city): string
    {
        return str_replace('{city}', $city, $this->pick(array_slice(DemoContent::ORGANIZATIONS, 0, 15))[0]);
    }

    // ────────────────────────── Organisations ──────────────────────────

    private function organizations(): void
    {
        $admins = $followers = [];
        $target = (int) min(140, max(30, count($this->members) / 4));
        $cities = array_values(array_unique(DemoContent::CITIES));
        $seen = [];

        for ($i = 0; count($this->organizations) < $target && $i < $target * 6; $i++) {
            [$pattern, $type, $description] = DemoContent::ORGANIZATIONS[$i % count(DemoContent::ORGANIZATIONS)];
            $city = $i < count(DemoContent::ORGANIZATIONS) ? $this->pick(['Casablanca', 'Rabat', 'Marrakech', 'Tanger', 'Fès']) : $this->pick($cities);
            $name = str_replace('{city}', $city, $pattern);

            if (isset($seen[$name])) {
                continue;
            }

            $seen[$name] = true;
            $owner = $this->members[count($this->organizations) < 8 ? count($this->organizations) + 1 : mt_rand(1, count($this->members) - 1)];
            [$lat, $lng] = $this->coordinates[$city] ?? [33.57, -7.59];
            $pending = count($this->organizations) >= 8 && $this->chance(6);
            $created = $this->now->subDays(mt_rand(5, 170));

            $organization = new Organization;
            $organization->forceFill([
                'name' => $name, 'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)), 'type' => $type, 'city' => $city,
                'description' => $description, 'created_by' => $owner->id,
                'status' => $pending ? AccountStatus::Pending : AccountStatus::Approved,
                'address' => $this->pick(['Boulevard Mohammed V', 'Avenue Hassan II', 'Boulevard Zerktouni', 'Avenue des FAR', 'Rue Ibn Sina', 'Quartier administratif', 'Avenue Mohammed VI']),
                'phone' => '+212 5 '.mt_rand(22, 39).' '.mt_rand(10, 99).' '.mt_rand(10, 99).' '.mt_rand(10, 99),
                'website' => $this->chance(50) ? 'https://'.Str::slug($name).'.example.ma' : null,
                'opening_hours' => in_array($type, ['pharmacy', 'practice', 'laboratory', 'imaging', 'clinic'], true) ? "Lun–Ven 8 h 30–18 h 30\nSam 9 h–13 h" : null,
                'latitude' => round($lat + (mt_rand(-40, 40) / 1000), 5), 'longitude' => round($lng + (mt_rand(-40, 40) / 1000), 5),
                'on_duty_until' => $type === 'pharmacy' && $this->chance(30) ? $this->now->addDays(mt_rand(1, 4))->toDateString() : null,
                'logo_path' => $this->logo($name, count($this->organizations)),
                'created_at' => $created, 'updated_at' => $created,
            ]);

            $organization->save();
            $this->organizations[] = $organization;

            $admins[] = ['organization_id' => $organization->id, 'user_id' => $owner->id];
            $crowd = $pending ? [] : $this->sample($this->members, mt_rand(4, (int) max(8, count($this->members) / 6)));

            foreach ([$owner, ...$crowd] as $follower) {
                $followers["{$organization->id}-{$follower->id}"] = ['organization_id' => $organization->id, 'user_id' => $follower->id];
            }
        }

        $this->bulk('organization_admins', $admins);
        $this->bulk('organization_followers', array_values($followers));
    }

    /**
     * @return list<Organization>
     */
    private function approvedOrganizations(): array
    {
        return array_values(array_filter($this->organizations, fn (Organization $o): bool => $o->status === AccountStatus::Approved));
    }

    /**
     * @param  list<string>  $types
     * @return list<Organization>
     */
    private function organizationsOfType(array $types): array
    {
        $approved = $this->approvedOrganizations();
        $matching = array_values(array_filter($approved, fn (Organization $o): bool => in_array($o->type->value, $types, true)));

        return $matching === [] ? $approved : $matching;
    }

    // ─────────────────────────── Connections ───────────────────────────

    private function connections(): void
    {
        $rows = [];
        $pairs = [];
        $count = count($this->members);

        $link = function (int $a, int $b, bool $accepted) use (&$rows, &$pairs): void {
            if ($a === $b || isset($pairs[min($a, $b).'-'.max($a, $b)])) {
                return;
            }

            $pairs[min($a, $b).'-'.max($a, $b)] = true;
            $from = $this->members[$a];
            $to = $this->members[$b];
            $when = $this->now->subDays(mt_rand(1, 120));

            $rows[] = ['requester_id' => $from->id, 'addressee_id' => $to->id, 'status' => $accepted ? Connection::ACCEPTED : Connection::PENDING,
                'accepted_at' => $accepted ? $when : null, 'created_at' => $when, 'updated_at' => $when];

            if ($accepted) {
                $this->network[$from->id][] = $to->id;
                $this->network[$to->id][] = $from->id;
            }
        };

        foreach ($this->members as $index => $user) {
            // People mostly know colleagues of their profession or their city.
            $near = array_keys(array_filter($this->members, fn (User $other): bool => $other->city === $user->city || $other->profession === $user->profession));
            $wanted = $index < 9 ? (int) min($count - 1, max(12, $count / 5)) : mt_rand(3, 14);

            for ($k = 0; $k < $wanted; $k++) {
                $link($index, $this->chance(75) && $near !== [] ? $this->pick($near) : mt_rand(1, $count - 1), true);
            }
        }

        // Invitations still waiting for an answer, several of them for the named accounts.
        for ($k = 0; $k < (int) ($count / 3); $k++) {
            $link(mt_rand(9, max(9, $count - 1)), $k < 40 ? 1 + ($k % 8) : mt_rand(1, $count - 1), false);
        }

        for ($k = 1; $k < 9 && $count > 20; $k++) {
            $link($k, mt_rand(9, $count - 1), false);
        }

        $this->bulk('connections', $rows);
    }

    // ───────────────────────────── Groups ──────────────────────────────

    private function groups(): void
    {
        $rows = [];

        foreach (DemoContent::GROUPS as $index => [$name, $visibility, $description]) {
            $owner = $this->members[$index < 2 ? $index + 1 : mt_rand(1, count($this->members) - 1)];
            $created = $this->now->subDays(mt_rand(30, 160));

            $group = new Group;
            $group->forceFill([
                'name' => $name, 'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)), 'visibility' => $visibility, 'description' => $description,
                'rules' => "Aucune donnée permettant d’identifier un patient.\nRestez factuels et confraternels.\nPas de démarchage commercial.",
                'created_by' => $owner->id, 'created_at' => $created, 'updated_at' => $created,
            ])->save();
            $this->groups[] = $group;

            $rows["{$group->id}-{$owner->id}"] = ['group_id' => $group->id, 'user_id' => $owner->id, 'role' => Group::ADMIN, 'status' => Group::ACTIVE];

            foreach ($this->sample($this->members, mt_rand(8, (int) max(12, count($this->members) / 5))) as $member) {
                $rows["{$group->id}-{$member->id}"] ??= ['group_id' => $group->id, 'user_id' => $member->id, 'role' => Group::MEMBER,
                    'status' => $visibility === Group::CLOSED && $this->chance(15) ? Group::PENDING : Group::ACTIVE];
            }

            // The demo doctor sits in half of the groups.
            if ($index % 2 === 0) {
                $rows["{$group->id}-{$this->members[1]->id}"] ??= ['group_id' => $group->id, 'user_id' => $this->members[1]->id, 'role' => Group::MEMBER, 'status' => Group::ACTIVE];
            }
        }

        $this->bulk('group_members', array_values($rows));
    }

    /**
     * @return list<int>
     */
    private function groupMemberIds(Group $group): array
    {
        return array_values(array_map(intval(...), DB::table('group_members')->where('group_id', $group->id)->where('status', Group::ACTIVE)->pluck('user_id')->all()));
    }

    // ───────────────────────────── Posts ───────────────────────────────

    private function posts(): void
    {
        $topics = array_keys(DemoContent::TOPICS);
        $total = (int) (count($this->members) * 1.6);
        $byId = collect($this->members)->keyBy('id');
        $administered = [];

        foreach ($this->approvedOrganizations() as $organization) {
            $administered[$organization->created_by][] = $organization;
        }

        for ($i = 0; $i < $total; $i++) {
            // The named accounts publish often, and a third of everything is from the last two days.
            $author = $this->chance(14) ? $this->members[mt_rand(1, 8)] : $this->members[mt_rand(1, count($this->members) - 1)];
            $when = $this->chance(35) ? $this->now->subMinutes(mt_rand(4, 2880)) : $this->now->subDays(mt_rand(2, 75))->subMinutes(mt_rand(0, 1400));
            $topic = $this->pick($topics);
            [$tags, $sentences] = DemoContent::TOPICS[$topic];
            $hashtags = ' #'.implode(' #', $this->sample($tags, mt_rand(1, 2)));
            $body = $this->pick(DemoContent::OPENINGS).$this->pick($sentences).$this->pick(DemoContent::CLOSINGS);
            $mention = null;

            if ($this->chance(9) && ($this->network[$author->id] ?? []) !== []) {
                $mention = $byId[$this->pick($this->network[$author->id])];
                $body .= " Qu’en dit @{$mention->name} ?";
            }

            $post = $this->post([
                'user_id' => $author->id, 'body' => $body.$hashtags,
                'organization_id' => isset($administered[$author->id]) && $this->chance(45) ? $this->pick($administered[$author->id])->id : null,
            ], $when);

            if ($mention !== null) {
                $post->mentionedUsers()->attach($mention->id);
            }

            if ($this->chance(12)) {
                $path = $this->poster($this->pick($tags), $i);
                $post->media()->create(['kind' => 'image', 'path' => $path, 'name' => basename($path), 'size' => Storage::disk('public')->size($path), 'position' => 0]);
            }
        }

        foreach (DemoContent::POLLS as $index => [$question, $options, $tag]) {
            $post = $this->post(['user_id' => $this->members[1 + ($index % 8)]->id, 'body' => "{$question} #{$tag}"], $this->now->subHours(6 + $index * 19));
            $poll = $post->poll()->create(['closes_at' => $this->now->addDays(mt_rand(2, 9))]);
            $ids = [];

            foreach ($options as $position => $label) {
                $ids[] = $poll->options()->create(['label' => $label, 'position' => $position])->id;
            }

            $votes = [];

            foreach ($this->sample($this->members, (int) min(count($this->members) - 1, mt_rand(15, 60))) as $voter) {
                // The demo doctor has not voted yet, so the poll can be tried.
                if ($voter->id !== $this->members[1]->id) {
                    $votes[] = ['poll_id' => $poll->id, 'poll_option_id' => $ids[min(mt_rand(0, count($ids) - 1), mt_rand(0, count($ids) - 1))], 'user_id' => $voter->id];
                }
            }

            $this->bulk('poll_votes', $votes);
        }

        // Group discussions, only seen by the members of each group.
        foreach ($this->groups as $group) {
            $ids = $this->groupMemberIds($group);

            for ($k = 0, $max = mt_rand(4, 10); $k < $max; $k++) {
                [$tags, $sentences] = DemoContent::TOPICS[$this->pick($topics)];
                $this->post(['user_id' => $this->pick($ids), 'group_id' => $group->id, 'body' => $this->pick($sentences).' #'.$this->pick($tags)],
                    $this->now->subHours(mt_rand(2, 900)));
            }
        }

        // Reposts of public posts.
        $public = array_values(array_filter($this->posts, fn (Post $p): bool => $p->group_id === null));

        for ($k = 0; $k < (int) ($total / 9); $k++) {
            $original = $this->pick($public);
            $when = CarbonImmutable::parse($original->created_at)->addMinutes(mt_rand(20, 2000));
            $note = $this->pick(DemoContent::REPOST_NOTES);

            $this->post(['user_id' => $this->members[mt_rand(1, count($this->members) - 1)]->id, 'body' => $note,
                'shared_post_id' => $original->id, 'is_repost' => true], $when->greaterThan($this->now) ? $this->now->subMinutes(mt_rand(3, 200)) : $when);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function post(array $attributes, CarbonImmutable $when): Post
    {
        $post = new Post;
        $post->forceFill([...$attributes, 'created_at' => $when, 'updated_at' => $when])->save();
        $post->syncTags();

        return $this->posts[] = $post;
    }

    /**
     * Writes the feed post announcing an event, an offer or a classified.
     */
    private function announce(Model $subject, string $body, CarbonImmutable $when): void
    {
        $this->post([
            'user_id' => $subject->getAttribute('user_id'), 'organization_id' => $subject->getAttribute('organization_id'),
            'group_id' => $subject->getAttribute('group_id'), 'body' => $body,
            'subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->getKey(),
        ], $when);
    }

    private function engagement(): void
    {
        $likes = $commentLikes = [];
        $reactions = ['like', 'like', 'like', 'like', 'bravo', 'bravo', 'support', 'insightful', 'insightful'];
        $memberIds = array_map(fn (User $u): int => $u->id, $this->members);
        $comments = 0;

        foreach ($this->posts as $post) {
            $audience = $post->group_id !== null
                ? DB::table('group_members')->where('group_id', $post->group_id)->where('status', Group::ACTIVE)->pluck('user_id')->all()
                : $memberIds;
            $popular = $this->chance(12);

            foreach ($this->sample($audience, (int) min(count($audience), $popular ? mt_rand(25, 90) : mt_rand(0, 14))) as $id) {
                $likes[] = ['post_id' => $post->id, 'user_id' => $id, 'reaction' => $this->pick($reactions)];
            }

            $posted = CarbonImmutable::parse($post->created_at);
            $thread = [];

            foreach ($this->sample($audience, (int) min(count($audience), $popular ? mt_rand(3, 9) : ($this->chance(45) ? mt_rand(1, 3) : 0))) as $id) {
                $when = $this->after($posted, 5, 1500);
                $comment = $post->comments()->forceCreate(['post_id' => $post->id, 'user_id' => $id, 'body' => $this->pick(DemoContent::COMMENTS), 'created_at' => $when, 'updated_at' => $when]);
                $thread[] = $comment;
                $comments++;

                foreach ($this->sample($audience, (int) min(count($audience), mt_rand(0, 4))) as $liker) {
                    $commentLikes[] = ['comment_id' => $comment->id, 'user_id' => $liker];
                }
            }

            // The author answers some of the comments.
            foreach ($thread as $comment) {
                if ($this->chance(35)) {
                    $when = $this->after(CarbonImmutable::parse($comment->created_at), 3, 300);
                    $post->comments()->forceCreate(['post_id' => $post->id, 'user_id' => $post->user_id, 'parent_id' => $comment->id,
                        'body' => $this->pick(DemoContent::REPLIES), 'created_at' => $when, 'updated_at' => $when]);
                }
            }
        }

        $this->bulk('post_likes', $likes);
        $this->bulk('comment_likes', $commentLikes);

        $follows = $saved = $endorsements = $views = [];

        foreach ($this->members as $index => $user) {
            foreach ($this->sample(['formation', 'vaccination', 'officine', 'organisation', 'recrutement', 'numérique', 'urgences', 'prévention', 'installation'], $index < 9 ? 4 : mt_rand(0, 2)) as $tag) {
                $follows[] = ['user_id' => $user->id, 'tag' => $tag];
            }

            foreach ($this->sample($this->posts, $index < 9 ? 6 : ($this->chance(25) ? 2 : 0)) as $post) {
                if ($post->group_id === null) {
                    $saved["{$user->id}-{$post->id}"] = ['user_id' => $user->id, 'item_type' => SavedItem::POST, 'item_id' => $post->id];
                }
            }

            foreach ($this->sample($this->network[$user->id] ?? [], $index < 9 ? 25 : mt_rand(0, 6)) as $viewer) {
                $day = $this->now->subDays(mt_rand(0, 27))->toDateString();
                $views["{$viewer}-{$user->id}-{$day}"] = ['viewer_id' => $viewer, 'viewed_id' => $user->id, 'viewed_on' => $day];
            }
        }

        foreach (DB::table('skills')->whereIn('user_id', $memberIds)->get(['id', 'user_id']) as $skill) {
            foreach ($this->sample($this->network[(int) $skill->user_id] ?? [], mt_rand(0, 5)) as $endorser) {
                $endorsements["{$skill->id}-{$endorser}"] = ['skill_id' => $skill->id, 'user_id' => $endorser];
            }
        }

        $this->bulk('tag_follows', $follows);
        $this->bulk('saved_items', array_values($saved));
        $this->bulk('profile_views', array_values($views));
        $this->bulk('skill_endorsements', array_values($endorsements));
    }

    // ─────────────────────── Events, offers, services ───────────────────────

    private function events(): void
    {
        $attendees = [];
        $hosts = $this->organizationsOfType(['hospital', 'clinic', 'university', 'professional_body', 'association', 'pharma_company']);
        $rounds = (int) max(1, ceil(count($this->members) / 150));

        for ($round = 0; $round < $rounds; $round++) {
            foreach (DemoContent::EVENTS as $index => [$title, $description, $format, $hours]) {
                $organization = $this->chance(70) ? $this->pick($hosts) : null;
                $group = $organization === null && $this->chance(40) ? $this->pick($this->groups) : null;
                $organizer = $organization !== null ? $organization->created_by : ($group !== null ? $group->created_by : $this->members[mt_rand(1, 8)]->id);
                $past = ($index + $round) % 4 === 0;
                $day = $past ? $this->now->subDays(mt_rand(6, 70)) : $this->now->addDays(mt_rand(2, 75));
                $starts = $day->setTime($format === Event::ONLINE ? 20 : 9, $format === Event::ONLINE ? 30 : 0);
                $city = $organization !== null ? $organization->city : $this->pick(DemoContent::CITIES);
                $created = $starts->subDays(mt_rand(20, 45))->subMinutes(mt_rand(0, 600));
                $created = $created->greaterThan($this->now->subHours(2)) ? $this->now->subHours(mt_rand(2, 200)) : $created;

                $duration = (int) (($hours ?: 2.0) * 60) + ($format === Event::IN_PERSON ? 60 : 0);

                $event = new Event;
                $event->forceFill([
                    'user_id' => $organizer, 'organization_id' => $organization?->id, 'group_id' => $group?->id,
                    'title' => $round === 0 ? $title : "{$title} — {$city}", 'description' => $description, 'format' => $format,
                    'location' => $format === Event::IN_PERSON ? ($organization !== null ? $organization->name : 'Centre de conférences').', salle '.mt_rand(1, 6) : null,
                    'city' => $format === Event::IN_PERSON ? $city : null,
                    'url' => $format === Event::ONLINE ? 'https://visio.example.ma/'.Str::slug($title) : null,
                    'starts_at' => $starts, 'ends_at' => $starts->addMinutes($duration),
                    'training_hours' => $hours, 'created_at' => $created, 'updated_at' => $created,
                ])->save();

                $pool = $group !== null ? $this->groupMemberIds($group) : array_map(fn (User $u): int => $u->id, $this->members);
                $going = $this->sample($pool, (int) min(count($pool), mt_rand(6, 45)));

                // The demo doctor attends some of the open events, so "Mes événements" and the certificates are filled.
                if ($group === null && $index % 3 === 0) {
                    $going[] = $this->members[1]->id;
                }

                foreach (array_unique([$organizer, ...$going]) as $id) {
                    $attendees[] = ['event_id' => $event->id, 'user_id' => $id, 'attended_at' => $past && ($id === $this->members[1]->id || $this->chance(70)) ? $starts : null];
                }

                $this->announce($event, $this->pick([
                    'Nouvel événement : inscrivez-vous et partagez-le autour de vous. #événement',
                    'Les inscriptions sont ouvertes, les places sont limitées. #formation #événement',
                    'Nous serons heureux de vous y retrouver. #événement',
                ]), $created);
            }
        }

        $this->bulk('event_attendees', $attendees);
    }

    private function jobs(): void
    {
        $applications = [];
        $rounds = (int) max(1, ceil(count($this->members) / 120));
        $saved = [];

        for ($round = 0; $round < $rounds; $round++) {
            foreach (DemoContent::JOBS as [$title, $contract, $profession, $description]) {
                $organization = $this->pick($this->organizationsOfType(match (true) {
                    str_contains($title, 'pharmacie') || $title === 'Pharmacien adjoint' || str_starts_with($title, 'Pharmacien remplaçant') => ['pharmacy'],
                    str_starts_with($title, 'Délégué') => ['pharma_company', 'wholesaler'],
                    $profession === 'biologist' || str_contains($title, 'laboratoire') => ['laboratory'],
                    str_contains($title, 'radiologie') => ['imaging'],
                    in_array($profession, ['dentist', 'optician', 'physiotherapist', 'dietitian'], true) || str_contains($title, 'associé') => ['practice'],
                    default => ['hospital', 'clinic'],
                }));
                $created = $this->now->subHours(mt_rand(3, 24 * 40));
                $closed = $this->chance(10);

                $offer = new JobOffer;
                $offer->forceFill([
                    'organization_id' => $organization->id, 'user_id' => $organization->created_by, 'title' => $title, 'contract_type' => $contract,
                    'profession' => $profession, 'city' => $organization->city, 'description' => $description,
                    'status' => $closed ? JobOffer::CLOSED : JobOffer::OPEN,
                    'closes_on' => $closed ? null : ($this->chance(60) ? $this->now->addDays(mt_rand(10, 60))->toDateString() : null),
                    'created_at' => $created, 'updated_at' => $created,
                ])->save();

                $candidates = array_values(array_filter($this->members, fn (User $u): bool => $u->profession->value === $profession && $u->id !== $organization->created_by));

                foreach ($this->sample($candidates, (int) min(count($candidates), mt_rand(0, 7))) as $candidate) {
                    $applications[] = ['job_offer_id' => $offer->id, 'user_id' => $candidate->id,
                        'message' => $this->chance(70) ? 'Bonjour, votre offre correspond à mon projet professionnel. Je reste disponible pour un échange.' : null];
                }

                if ($this->chance(20)) {
                    $saved[] = ['user_id' => $this->members[1]->id, 'item_type' => SavedItem::JOB, 'item_id' => $offer->id];
                }

                $this->announce($offer, $this->pick([
                    'Nous recrutons. Consultez l’offre et postulez directement. #recrutement',
                    'Une belle opportunité à pourvoir dans notre équipe. Partagez autour de vous ! #recrutement #emploi',
                    'Notre équipe s’agrandit. #recrutement',
                ]), $created);
            }
        }

        $this->bulk('job_applications', $applications);
        $this->bulk('saved_items', $saved);
    }

    private function services(): void
    {
        $candidates = [];
        $rounds = (int) max(1, ceil(count($this->members) / 100));

        for ($k = 0; $k < 14 * $rounds; $k++) {
            $author = $this->members[$k < 6 ? 1 + $k : mt_rand(1, count($this->members) - 1)];

            if (in_array($author->profession, [Profession::Student, Profession::Manager], true)) {
                continue;
            }

            $duty = $this->chance(35);
            $starts = $this->now->addDays(mt_rand(4, 80));
            $created = $this->now->subHours(mt_rand(2, 24 * 20));

            $replacement = new Replacement;
            $replacement->forceFill([
                'user_id' => $author->id, 'kind' => $duty ? Replacement::DUTY : Replacement::REPLACEMENT, 'profession' => $author->profession,
                'specialty' => $author->specialty, 'city' => $author->city, 'starts_on' => $starts->toDateString(),
                'ends_on' => $starts->addDays($duty ? mt_rand(0, 2) : mt_rand(5, 30))->toDateString(), 'details' => $this->pick(DemoContent::REPLACEMENT_DETAILS),
                'filled_at' => $this->chance(12) ? $this->now->subHours(mt_rand(1, 40)) : null, 'created_at' => $created, 'updated_at' => $created,
            ])->save();

            $peers = array_values(array_filter($this->members, fn (User $u): bool => $u->profession === $author->profession && $u->id !== $author->id));

            foreach ($this->sample($peers, (int) min(count($peers), mt_rand(0, 4))) as $peer) {
                $candidates[] = ['replacement_id' => $replacement->id, 'user_id' => $peer->id, 'message' => 'Bonjour, je suis disponible sur ces dates. Je vous envoie mon CV.'];
            }

            $this->announce($replacement, $duty ? 'Je cherche un confrère pour assurer une garde. #garde' : 'Je cherche un remplaçant. #remplacement', $created);
        }

        $this->bulk('replacement_candidates', $candidates);

        for ($round = 0; $round < $rounds; $round++) {
            foreach (DemoContent::LISTINGS as $index => [$category, $title, $description, $price]) {
                $author = $this->members[mt_rand(1, count($this->members) - 1)];
                $created = $this->now->subHours(mt_rand(2, 24 * 35));

                $listing = new Listing;
                $listing->forceFill([
                    'user_id' => $author->id, 'category' => $category, 'title' => $title, 'description' => $description, 'price' => $price,
                    'city' => $author->city, 'contact_phone' => $this->chance(60) ? '+212 6 '.mt_rand(10, 99).' '.mt_rand(10, 99).' '.mt_rand(10, 99).' '.mt_rand(10, 99) : null,
                    'image_path' => $category === 'equipment' || $this->chance(30) ? $this->poster(Str::limit($title, 26, '…'), 1000 + $index + $round * 100) : null,
                    'closed_at' => $this->chance(8) ? $this->now->subHours(mt_rand(1, 60)) : null, 'created_at' => $created, 'updated_at' => $created,
                ])->save();

                $this->announce($listing, 'Nouvelle annonce professionnelle. #annonce', $created);
            }
        }

        foreach (DemoContent::ADVICE as $index => [$profession, $specialty, $title, $body]) {
            $author = $this->members[$index < 3 ? 2 + $index : mt_rand(1, count($this->members) - 1)];
            $created = $this->now->subHours(mt_rand(3, 24 * 25));
            $request = new AdviceRequest;
            $request->forceFill([
                'user_id' => $author->id, 'profession' => $profession, 'specialty' => $this->chance(60) ? $specialty : null, 'title' => $title, 'body' => $body,
                'closed_at' => $this->chance(15) ? $this->now->subHours(mt_rand(1, 40)) : null, 'created_at' => $created, 'updated_at' => $created,
            ])->save();

            $experts = array_values(array_filter($this->members, fn (User $u): bool => $u->profession->value === $profession && $u->id !== $author->id));

            foreach ($this->sample($experts, (int) min(count($experts), mt_rand(0, 3))) as $expert) {
                $when = $this->after($created, 20, 900);
                $request->replies()->forceCreate(['advice_request_id' => $request->id, 'thread_user_id' => $expert->id, 'user_id' => $expert->id,
                    'body' => $this->pick(DemoContent::ADVICE_REPLIES), 'created_at' => $when, 'updated_at' => $when]);

                if ($this->chance(50)) {
                    $answer = $this->after($when, 10, 300);
                    $request->replies()->forceCreate(['advice_request_id' => $request->id, 'thread_user_id' => $expert->id, 'user_id' => $author->id,
                        'body' => 'Merci beaucoup pour cette réponse précise, c’est très clair.', 'created_at' => $answer, 'updated_at' => $answer]);
                }
            }
        }
    }

    // ───────────────────── Messages, queue, notifications ─────────────────────

    private function conversations(): void
    {
        $byId = collect($this->members)->keyBy('id');

        foreach ($this->members as $index => $user) {
            $contacts = $this->sample($this->network[$user->id] ?? [], $index < 9 ? 9 : ($this->chance(30) ? 1 : 0));

            foreach ($contacts as $position => $contactId) {
                $other = $byId[$contactId];
                $conversation = Conversation::betweenUsers($user, $other);

                if ($conversation->last_message_at !== null) {
                    continue;
                }

                $script = $this->pick(DemoContent::MESSAGES);
                $at = $this->now->subMinutes($index < 9 ? 15 + $position * mt_rand(90, 600) : mt_rand(60, 40000));
                $start = $at->subMinutes(count($script) * 7);
                $rows = [];

                foreach ($script as $line => $body) {
                    $sent = $start->addMinutes($line * 7);
                    // The other member opens the exchange; the last line of the newest threads is still unread.
                    $sender = $line % 2 === 0 ? $other : $user;
                    $unread = $line === count($script) - 1 && $position < 3 && $sender->id !== $user->id;
                    $rows[] = ['conversation_id' => $conversation->id, 'sender_id' => $sender->id, 'body' => $body,
                        'read_at' => $unread ? null : $sent->addMinutes(2), 'created_at' => $sent, 'updated_at' => $sent];
                    $at = $sent;
                }

                DB::table('messages')->insert($rows);
                $conversation->forceFill(['last_message_at' => $at])->save();
            }
        }
    }

    /**
     * Registrations and organisations waiting for the Shita team, plus a few reports.
     */
    private function waitingRoom(): void
    {
        $count = (int) max(8, count($this->members) / 20);

        for ($i = 0; $i < $count; $i++) {
            $profession = $this->pick(array_keys(DemoContent::PROFESSIONS));
            $city = $this->pick(DemoContent::CITIES);
            $created = $this->now->subHours(mt_rand(1, 96));

            $user = new User;
            $user->forceFill([
                'name' => $this->uniqueName($this->chance(50), in_array($profession, ['doctor', 'dentist'], true)),
                'email' => 'demande'.($i + 1).'@'.self::DOMAIN, 'password' => $this->passwordHash, 'profession' => $profession,
                'specialty' => $this->pick(DemoContent::PROFESSIONS[$profession][1]), 'city' => $city,
                'license_number' => $this->chance(85) ? (string) mt_rand(100000000, 999999999) : null,
                'status' => AccountStatus::Pending, 'email_verified_at' => $created, 'created_at' => $created, 'updated_at' => $created,
            ])->save();
        }

        $reasons = ['advertising', 'misinformation', 'other'];

        foreach ($this->sample(array_values(array_filter($this->posts, fn (Post $p): bool => $p->group_id === null && $p->subject_type === null)), 4) as $index => $post) {
            Report::query()->forceCreate([
                'reporter_id' => $this->members[mt_rand(9, count($this->members) - 1)]->id, 'target_type' => 'post', 'target_id' => $post->id,
                'reason' => $reasons[$index % 3], 'details' => $index % 2 === 0 ? 'Ce message ressemble à du démarchage commercial.' : null,
                'status' => Report::OPEN, 'created_at' => $this->now->subHours(mt_rand(1, 50)), 'updated_at' => $this->now,
            ]);
        }
    }

    private function notifications(): void
    {
        $byId = collect($this->members)->keyBy('id');

        foreach (array_slice($this->members, 1, 8) as $user) {
            $contacts = array_map(fn (int $id): User => $byId[$id], $this->sample($this->network[$user->id] ?? [], 9));

            if (count($contacts) < 9) {
                continue;
            }

            $own = array_values(array_filter($this->posts, fn (Post $p): bool => $p->user_id === $user->id && $p->group_id === null));
            $url = fn (): string => $own === [] ? '/feed' : '/posts/'.$this->pick($own)->id;

            $items = [
                ['post_liked', '%s a réagi à votre publication.', $url()],
                ['post_commented', '%s a commenté votre publication.', $url()],
                ['connection_request', '%s souhaite rejoindre votre réseau.', '/network'],
                ['connection_accepted', '%s a accepté votre invitation.', '/network'],
                ['skill_endorsed', '%s a recommandé l’une de vos compétences.', '/members/'.$user->id],
                ['post_shared', '%s a partagé votre publication.', $url()],
                ['mentioned', '%s vous a mentionné dans une publication.', '/feed'],
                ['post_liked', '%s a réagi à votre publication.', $url()],
                ['event_attendee', '%s participe à votre événement.', '/events'],
            ];

            foreach ($items as $index => [$kind, $message, $link]) {
                $when = $this->now->subMinutes(20 + $index * mt_rand(50, 400));
                $actor = $contacts[$index];

                DB::table('notifications')->insert([
                    'id' => (string) Str::uuid(), 'type' => ActivityNotification::class, 'notifiable_type' => $user->getMorphClass(), 'notifiable_id' => $user->id,
                    'data' => json_encode((new ActivityNotification($kind, sprintf($message, $actor->name), $link, $actor))->toArray($user)),
                    'read_at' => $index < 5 ? null : $when->addMinutes(30), 'created_at' => $when, 'updated_at' => $when,
                ]);
            }
        }
    }

    // ───────────────────────────── Pictures ─────────────────────────────

    private function avatar(string $name, int $index): string
    {
        $words = array_values(array_filter(explode(' ', str_replace('Dr ', '', $name))));
        $initials = mb_strtoupper(mb_substr($words[0] ?? '?', 0, 1).mb_substr($words[count($words) - 1] ?? '', 0, 1));
        [$dark, $light] = self::PALETTE[$index % count(self::PALETTE)];

        return $this->store("avatars/{$index}.svg", <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{$light}"/><stop offset="1" stop-color="{$dark}"/></linearGradient></defs><rect width="256" height="256" fill="url(#g)"/><circle cx="128" cy="104" r="46" fill="#fff" opacity=".22"/><path d="M36 256c8-56 46-88 92-88s84 32 92 88z" fill="#fff" opacity=".22"/><text x="128" y="150" font-family="Arial,Helvetica,sans-serif" font-size="84" font-weight="700" fill="#fff" text-anchor="middle">{$initials}</text></svg>
            SVG);
    }

    private function cover(int $index): string
    {
        [$dark, $light] = self::PALETTE[($index * 3 + 1) % count(self::PALETTE)];
        $shift = 60 + ($index * 37) % 500;

        return $this->store('covers/'.($index % 40).'.svg', <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 300" preserveAspectRatio="xMidYMid slice"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{$dark}"/><stop offset="1" stop-color="{$light}"/></linearGradient></defs><rect width="1200" height="300" fill="url(#g)"/><circle cx="{$shift}" cy="40" r="180" fill="#fff" opacity=".08"/><circle cx="980" cy="290" r="220" fill="#fff" opacity=".1"/><circle cx="760" cy="-30" r="120" fill="#FFC23D" opacity=".28"/><path d="M0 240 C300 180 520 320 800 230 S1100 200 1200 250 V300 H0z" fill="#fff" opacity=".12"/></svg>
            SVG);
    }

    private function logo(string $name, int $index): string
    {
        $words = array_values(array_filter(preg_split('/[\s’\'—-]+/u', $name) ?: [], fn (string $w): bool => mb_strlen($w) > 2 && ! in_array(mb_strtolower($w), ['des', 'les', 'aux'], true)));
        $initials = mb_strtoupper(mb_substr($words[0] ?? 'S', 0, 1).mb_substr($words[1] ?? '', 0, 1));
        [$dark] = self::PALETTE[($index * 7) % count(self::PALETTE)];

        return $this->store("logos/{$index}.svg", <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256"><rect width="256" height="256" rx="40" fill="#fff"/><rect x="14" y="14" width="228" height="228" rx="32" fill="{$dark}"/><path d="M118 40h20v28h28v20h-28v28h-20V88H90V68h28z" fill="#FFC23D"/><text x="128" y="200" font-family="Arial,Helvetica,sans-serif" font-size="76" font-weight="700" fill="#fff" text-anchor="middle">{$initials}</text></svg>
            SVG);
    }

    private function poster(string $label, int $index): string
    {
        [$dark, $light] = self::PALETTE[($index * 5 + 2) % count(self::PALETTE)];
        $size = mb_strlen($label) > 14 ? 44 : 72;
        $label = htmlspecialchars(Str::ucfirst($label), ENT_XML1);

        return $this->store("posters/{$index}.svg", <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 630"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{$dark}"/><stop offset="1" stop-color="{$light}"/></linearGradient></defs><rect width="1200" height="630" fill="url(#g)"/><circle cx="1040" cy="120" r="230" fill="#fff" opacity=".1"/><circle cx="140" cy="600" r="260" fill="#fff" opacity=".08"/><rect x="555" y="235" width="90" height="10" rx="5" fill="#FFC23D"/><text x="600" y="335" font-family="Arial,Helvetica,sans-serif" font-size="{$size}" font-weight="700" fill="#fff" text-anchor="middle">{$label}</text><text x="600" y="400" font-family="Arial,Helvetica,sans-serif" font-size="28" fill="#fff" opacity=".85" text-anchor="middle">ShitaConnect</text></svg>
            SVG);
    }

    private function store(string $path, string $svg): string
    {
        $path = self::FILES.'/'.$path;
        Storage::disk('public')->put($path, trim($svg));

        return $path;
    }

    // ───────────────────────────── Helpers ──────────────────────────────

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function bulk(string $table, array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $stamped = Schema::hasColumn($table, 'created_at');

        foreach (array_chunk($rows, 400) as $chunk) {
            DB::table($table)->insertOrIgnore($stamped
                ? array_map(fn (array $row): array => [...$row, 'created_at' => $row['created_at'] ?? $this->now, 'updated_at' => $row['updated_at'] ?? $this->now], $chunk)
                : $chunk);
        }
    }

    private function after(CarbonImmutable $moment, int $min, int $max): CarbonImmutable
    {
        $later = $moment->addMinutes(mt_rand($min, $max));

        return $later->greaterThan($this->now) ? $this->now->subMinutes(mt_rand(1, 30)) : $later;
    }

    private function chance(int $percent): bool
    {
        return mt_rand(1, 100) <= $percent;
    }

    /**
     * @template T
     *
     * @param  array<array-key, T>  $items
     * @return T
     */
    private function pick(array $items): mixed
    {
        $items = array_values($items);

        return $items[mt_rand(0, count($items) - 1)];
    }

    /**
     * @template T
     *
     * @param  array<array-key, T>  $items
     * @return list<T>
     */
    private function sample(array $items, int $count): array
    {
        $items = array_values($items);
        $count = min($count, count($items));

        if ($count <= 0) {
            return [];
        }

        $keys = [];

        while (count($keys) < $count) {
            $keys[mt_rand(0, count($items) - 1)] = true;
        }

        return array_map(fn (int $key) => $items[$key], array_keys($keys));
    }
}
