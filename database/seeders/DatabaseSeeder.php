<?php

namespace Database\Seeders;

use App\Enums\Availability;
use App\Enums\ContractType;
use App\Enums\ListingCategory;
use App\Enums\OrganizationType;
use App\Enums\Profession;
use App\Models\AdviceRequest;
use App\Models\Connection;
use App\Models\Conversation;
use App\Models\Event;
use App\Models\Group;
use App\Models\Listing;
use App\Models\Organization;
use App\Models\ProfileView;
use App\Models\Replacement;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Demo network for local development. Never run in production: every account
 * uses the password from SEED_USER_PASSWORD (default "password").
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Demo accounts with a known password: never on the live site.
        if (app()->isProduction()) {
            $this->command->error('Le jeu de démonstration ne s’installe pas en production. Utilisez : php artisan shita:admin');

            return;
        }

        $password = (string) config('app.seed_user_password');

        $member = fn (string $name, string $email, Profession $profession, ?string $specialty, string $city, string $headline, array $extra = []): User => User::factory()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'profession' => $profession,
            'specialty' => $specialty,
            'city' => $city,
            'headline' => $headline,
            ...$extra,
        ]);

        $admin = $member('Équipe Shita', 'admin@shitaconnect.test', Profession::Manager, null, 'Casablanca', 'Équipe de vérification ShitaConnect', ['is_admin' => true]);
        $salma = $member('Dr Salma Bennani', 'salma@shitaconnect.test', Profession::Doctor, 'Dermatologie', 'Casablanca', 'Dermatologue · Cabinet Bennani', [
            'bio' => 'Dermatologue libérale à Casablanca. Intérêt particulier pour la dermatologie pédiatrique et la télé-expertise.',
        ]);
        $youssef = $member('Youssef El Amrani', 'youssef@shitaconnect.test', Profession::Pharmacist, 'Officine', 'Rabat', 'Pharmacien titulaire · Pharmacie Al Amal');
        $nadia = $member('Dr Nadia Tazi', 'nadia@shitaconnect.test', Profession::Biologist, 'Biologie médicale', 'Marrakech', 'Biologiste responsable · Laboratoire Atlas');
        $karim = $member('Karim Idrissi', 'karim@shitaconnect.test', Profession::Nurse, 'Anesthésie-réanimation', 'Casablanca', 'Infirmier anesthésiste · Clinique Anfa');
        $hind = $member('Dr Hind Chraibi', 'hind@shitaconnect.test', Profession::Dentist, 'Orthodontie', 'Tanger', 'Orthodontiste');
        $omar = $member('Omar Lahlou', 'omar@shitaconnect.test', Profession::Student, 'Médecine, 6ᵉ année', 'Fès', 'Externe · Faculté de médecine de Fès');

        // Two requests waiting in the verification queue.
        User::factory()->pending()->create(['name' => 'Dr Mehdi Alaoui', 'email' => 'mehdi@shitaconnect.test', 'password' => $password, 'profession' => Profession::Doctor, 'specialty' => 'Cardiologie', 'city' => 'Agadir']);
        User::factory()->pending()->create(['name' => 'Sara Berrada', 'email' => 'sara@shitaconnect.test', 'password' => $password, 'profession' => Profession::Physiotherapist, 'city' => 'Rabat']);

        $salma->experiences()->createMany([
            ['title' => 'Dermatologue libérale', 'organization_name' => 'Cabinet Bennani', 'city' => 'Casablanca', 'started_on' => '2019-09-01'],
            ['title' => 'Médecin résidente en dermatologie', 'organization_name' => 'CHU Ibn Rochd', 'city' => 'Casablanca', 'started_on' => '2014-10-01', 'ended_on' => '2019-06-30'],
        ]);
        $salma->educations()->create(['school' => 'Faculté de médecine et de pharmacie de Casablanca', 'degree' => 'Doctorat en médecine', 'field' => 'Spécialité dermatologie', 'start_year' => 2007, 'end_year' => 2019]);

        $organization = function (string $name, OrganizationType $type, string $city, string $description, User $owner): Organization {
            $organization = Organization::factory()->create([
                'name' => $name, 'slug' => Str::slug($name), 'type' => $type, 'city' => $city,
                'description' => $description, 'created_by' => $owner->id,
            ]);
            $organization->admins()->attach($owner->id);
            $organization->followers()->attach($owner->id);

            return $organization;
        };

        $clinic = $organization('Clinique Anfa', OrganizationType::Clinic, 'Casablanca', 'Clinique pluridisciplinaire : chirurgie, maternité, réanimation et imagerie.', $karim);
        $lab = $organization('Laboratoire Atlas', OrganizationType::Laboratory, 'Marrakech', 'Laboratoire d’analyses de biologie médicale accrédité.', $nadia);
        $cabinet = $organization('Cabinet de dermatologie Dr Bennani', OrganizationType::Practice, 'Casablanca', 'Dermatologie médicale, pédiatrique et dermatoscopie digitale. Sur rendez-vous.', $salma);
        $cabinet->update([
            'address' => 'Boulevard d’Anfa', 'phone' => '+212 5 22 00 00 00', 'opening_hours' => "Lun–Ven 9 h–18 h\nSam 9 h–13 h",
            'latitude' => 33.5912, 'longitude' => -7.6356,
        ]);
        $clinic->update(['address' => 'Quartier Anfa', 'phone' => '+212 5 22 11 11 11', 'latitude' => 33.5855, 'longitude' => -7.6430]);
        $pharmacy = $organization('Pharmacie Al Amal', OrganizationType::Pharmacy, 'Rabat', 'Pharmacie d’officine, conseil et préparations magistrales.', $youssef);
        Organization::factory()->pending()->create(['name' => 'Centre d’imagerie du Nord', 'slug' => 'centre-imagerie-du-nord', 'type' => OrganizationType::Imaging, 'city' => 'Tanger', 'created_by' => $hind->id])
            ->admins()->attach($hind->id);

        $clinic->followers()->attach([$salma->id, $omar->id]);
        $lab->followers()->attach([$salma->id]);

        $connect = fn (User $a, User $b) => Connection::create(['requester_id' => $a->id, 'addressee_id' => $b->id, 'status' => Connection::ACCEPTED, 'accepted_at' => now()]);
        $connect($salma, $youssef);
        $connect($salma, $nadia);
        $connect($karim, $salma);
        $connect($youssef, $nadia);
        Connection::create(['requester_id' => $hind->id, 'addressee_id' => $salma->id]);
        Connection::create(['requester_id' => $omar->id, 'addressee_id' => $salma->id]);

        $post = fn (User $author, string $body, ?Organization $as = null, int $hoursAgo = 1) => $author->posts()->create([
            'body' => $body, 'organization_id' => $as?->id,
            'created_at' => now()->subHours($hoursAgo), 'updated_at' => now()->subHours($hoursAgo),
        ]);

        $first = $post($youssef, "Rappel aux confrères : la campagne de vaccination antigrippale a démarré. Pensez à vérifier vos stocks et la chaîne du froid.\n\nQui a déjà reçu ses doses à Rabat ? #vaccination #officine", null, 3);
        $first->likers()->attach([$salma->id, $nadia->id]);
        $first->comments()->create(['user_id' => $salma->id, 'body' => 'Merci Youssef. Beaucoup de demandes au cabinet cette semaine.']);

        $post($nadia, 'Le laboratoire étend ses horaires de prélèvement : ouverture dès 7 h du lundi au samedi.', $lab, 8);
        $post($karim, 'La clinique organise une journée de formation aux gestes d’urgence le mois prochain. Ouverte à tous les soignants, inscription auprès du secrétariat. #formation #urgences', $clinic, 20);
        $post($salma, 'Retour du congrès de dermatologie : très bonnes sessions sur la dermatoscopie digitale. Je partage mes notes avec les confrères intéressés. #dermatologie #formation', null, 30);
        $post($omar, 'Je recherche un stage d’été en médecine interne, de préférence à Fès ou Rabat. Merci pour vos recommandations ! #stage', null, 40);

        $share = $nadia->posts()->create([
            'body' => 'À faire circuler dans vos équipes. #vaccination', 'shared_post_id' => $first->id, 'is_repost' => true,
            'created_at' => now()->subHours(2), 'updated_at' => now()->subHours(2),
        ]);
        $share->likers()->attach([$karim->id => ['reaction' => 'insightful']]);

        $thread = $first->comments()->first();
        $first->comments()->create(['user_id' => $youssef->id, 'parent_id' => $thread?->id, 'body' => 'Même constat à l’officine, surtout chez les plus de 65 ans.']);
        $thread?->likers()->attach([$youssef->id, $nadia->id]);

        $derma = Group::query()->create([
            'name' => 'Dermatologie — cas cliniques', 'slug' => 'dermatologie-cas-cliniques', 'visibility' => Group::CLOSED,
            'description' => 'Échanges entre praticiens autour de cas cliniques de dermatologie.',
            'rules' => "Aucune donnée permettant d’identifier un patient.\nRestez factuels et confraternels.", 'created_by' => $salma->id,
        ]);
        $derma->people()->attach($salma->id, ['role' => Group::ADMIN, 'status' => Group::ACTIVE]);
        $derma->people()->attach($nadia->id, ['role' => Group::MEMBER, 'status' => Group::ACTIVE]);
        $derma->people()->attach($hind->id, ['role' => Group::MEMBER, 'status' => Group::PENDING]);
        $derma->posts()->create(['user_id' => $nadia->id, 'body' => 'Quel délai recommandez-vous pour le rendu d’une biopsie cutanée en ville ? #dermatologie', 'created_at' => now()->subHours(5), 'updated_at' => now()->subHours(5)]);

        $officine = Group::query()->create([
            'name' => 'Pharmaciens d’officine', 'slug' => 'pharmaciens-officine', 'visibility' => Group::OPEN,
            'description' => 'Ruptures, dispensation, organisation de l’officine : l’entraide entre titulaires et adjoints.', 'created_by' => $youssef->id,
        ]);
        $officine->people()->attach($youssef->id, ['role' => Group::ADMIN, 'status' => Group::ACTIVE]);

        $congress = Event::query()->create([
            'user_id' => $karim->id, 'organization_id' => $clinic->id, 'title' => 'Journée de formation aux gestes d’urgence',
            'description' => "Ateliers pratiques encadrés par l’équipe d’anesthésie-réanimation.\nOuvert à tous les soignants, places limitées.",
            'format' => Event::IN_PERSON, 'location' => 'Clinique Anfa, salle de simulation', 'city' => 'Casablanca',
            'starts_at' => now()->addDays(12)->setTime(9, 0), 'ends_at' => now()->addDays(12)->setTime(17, 0),
        ]);
        $congress->attendees()->attach([$karim->id, $salma->id, $nadia->id]);

        $webinar = Event::query()->create([
            'user_id' => $salma->id, 'group_id' => $derma->id, 'title' => 'Webinaire : dermatoscopie digitale en pratique',
            'description' => 'Retour d’expérience et discussion de cas, réservé aux membres du groupe.',
            'format' => Event::ONLINE, 'url' => 'https://visio.shitaconnect.test/dermatoscopie',
            'starts_at' => now()->addDays(5)->setTime(20, 30), 'ends_at' => now()->addDays(5)->setTime(21, 30),
        ]);
        $webinar->attendees()->attach([$salma->id]);

        // A past training session: Salma's attendance was confirmed.
        $workshop = Event::query()->create([
            'user_id' => $karim->id, 'organization_id' => $clinic->id, 'title' => 'Atelier : gestion des voies aériennes',
            'description' => 'Atelier pratique sur mannequin.', 'format' => Event::IN_PERSON, 'location' => 'Clinique Anfa',
            'city' => 'Casablanca', 'starts_at' => now()->subDays(20)->setTime(14, 0), 'ends_at' => now()->subDays(20)->setTime(18, 0),
            'training_hours' => 4,
        ]);
        $workshop->attendees()->attach([$karim->id, $salma->id], ['attended_at' => now()->subDays(20)]);
        $workshop->attendees()->attach($nadia->id);

        $pharmacy->update(['address' => 'Avenue Mohammed V', 'phone' => '+212 5 37 00 00 00', 'latitude' => 34.0180, 'longitude' => -6.8370, 'on_duty_until' => now()->addDays(2)->toDateString()]);

        $advice = AdviceRequest::query()->create([
            'user_id' => $karim->id, 'profession' => Profession::Doctor, 'specialty' => 'Dermatologie',
            'title' => 'Éruption sous traitement : quand réorienter ?',
            'body' => 'Question générale, sans donnée identifiante : devant une éruption apparue quelques jours après l’introduction d’un nouveau traitement, quels critères vous font demander un avis spécialisé en urgence ?',
        ]);
        $advice->replies()->create(['thread_user_id' => $salma->id, 'user_id' => $salma->id, 'body' => 'Signes de gravité à rechercher : atteinte muqueuse, décollement, fièvre, altération de l’état général. Dans ces cas, avis le jour même.']);

        $nadia->update(['availability' => Availability::Replacement]);
        Replacement::query()->create([
            'user_id' => $salma->id, 'kind' => Replacement::REPLACEMENT, 'profession' => Profession::Doctor, 'specialty' => 'Dermatologie',
            'city' => 'Casablanca', 'starts_on' => now()->addDays(30)->toDateString(), 'ends_on' => now()->addDays(44)->toDateString(),
            'details' => 'Cabinet de ville, consultations du lundi au vendredi. Secrétariat sur place.',
        ]);
        Replacement::query()->create([
            'user_id' => $youssef->id, 'kind' => Replacement::DUTY, 'profession' => Profession::Pharmacist,
            'city' => 'Rabat', 'starts_on' => now()->addDays(9)->toDateString(), 'ends_on' => now()->addDays(10)->toDateString(),
            'details' => 'Garde de week-end à l’officine.',
        ]);

        Listing::query()->create([
            'user_id' => $hind->id, 'category' => ListingCategory::Equipment, 'title' => 'Fauteuil dentaire, très bon état',
            'description' => 'Fauteuil révisé, vendu pour renouvellement du plateau technique. Visible sur rendez-vous.', 'price' => 38000, 'city' => 'Tanger',
        ]);
        Listing::query()->create([
            'user_id' => $youssef->id, 'category' => ListingCategory::Premises, 'title' => 'Local professionnel à partager, centre-ville',
            'description' => 'Deux salles de consultation disponibles trois jours par semaine, salle d’attente commune.', 'city' => 'Rabat', 'contact_phone' => '+212 6 00 00 00 00',
        ]);

        $question = $post($karim, "Garde de nuit aux urgences : quelle durée vous paraît la plus tenable ? L’avis de @{$salma->name} m’intéresse. #organisation", null, 3);
        $question->mentionedUsers()->attach($salma->id);
        $poll = $question->poll()->create(['closes_at' => now()->addDays(5)]);
        $options = collect(['12 heures', '18 heures', '24 heures'])
            ->map(fn (string $label, int $position) => $poll->options()->create(['label' => $label, 'position' => $position]));
        $poll->votes()->create(['poll_option_id' => $options[0]->id, 'user_id' => $nadia->id]);
        $poll->votes()->create(['poll_option_id' => $options[0]->id, 'user_id' => $youssef->id]);
        $poll->votes()->create(['poll_option_id' => $options[2]->id, 'user_id' => $hind->id]);
        DB::table('tag_follows')->insert(['user_id' => $salma->id, 'tag' => 'vaccination', 'created_at' => now(), 'updated_at' => now()]);

        $salma->update(['availability' => Availability::Replacement]);
        foreach (['Dermatoscopie', 'Dermatologie pédiatrique', 'Laser'] as $name) {
            $skill = $salma->skills()->create(['name' => $name]);
            $skill->endorsers()->attach($name === 'Laser' ? [] : [$youssef->id]);
        }
        ProfileView::query()->create(['viewer_id' => $youssef->id, 'viewed_id' => $salma->id, 'viewed_on' => now()->toDateString()]);
        ProfileView::query()->create(['viewer_id' => $hind->id, 'viewed_id' => $salma->id, 'viewed_on' => now()->subDays(2)->toDateString()]);

        $clinic->jobOffers()->create([
            'user_id' => $karim->id, 'title' => 'Infirmier(ère) de bloc opératoire', 'contract_type' => ContractType::Permanent,
            'profession' => Profession::Nurse, 'city' => 'Casablanca',
            'description' => "La Clinique Anfa recrute un(e) infirmier(ère) de bloc opératoire.\n\n- 2 ans d’expérience souhaités\n- Poste de jour, astreintes partagées",
        ]);
        $pharmacy->jobOffers()->create([
            'user_id' => $youssef->id, 'title' => 'Pharmacien remplaçant (août)', 'contract_type' => ContractType::Replacement,
            'profession' => Profession::Pharmacist, 'city' => 'Rabat',
            'description' => 'Remplacement du titulaire du 1ᵉʳ au 31 août. Officine de quartier, équipe de trois préparateurs.',
        ]);

        $conversation = Conversation::betweenUsers($salma, $youssef);
        $conversation->messages()->create(['sender_id' => $youssef->id, 'body' => 'Bonjour Salma, as-tu reçu le nouveau protocole pour les préparations magistrales ?', 'created_at' => now()->subHours(2)]);
        $conversation->update(['last_message_at' => now()->subHours(2)]);

        unset($admin);
    }
}
