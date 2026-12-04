<?php

namespace App\Console\Commands;

use App\Support\Demo\DemoNetwork;
use Illuminate\Console\Command;

/**
 * Fills the site with an invented but lively network, to try ShitaConnect the
 * way members really use it. Removable at any time with --purge.
 */
class DemoData extends Command
{
    protected $signature = 'shita:demo
        {--members=300 : Number of verified members to create}
        {--password= : Password shared by every demo account (required in production)}
        {--fresh : Remove the previous demo network first}
        {--purge : Only remove the demo network}';

    protected $description = 'Create (or remove) a rich demonstration network';

    public function handle(): int
    {
        if ($this->option('purge')) {
            $this->info(DemoNetwork::purge().' comptes de démonstration supprimés, avec tout ce qu’ils avaient créé.');

            return self::SUCCESS;
        }

        $password = (string) ($this->option('password') ?: (app()->isProduction() ? '' : config('app.seed_user_password')));

        if (app()->isProduction() && mb_strlen($password) < 10) {
            $this->error('En production, donnez un mot de passe d’au moins 10 caractères : --password="…"');

            return self::FAILURE;
        }

        $members = max(20, min(2000, (int) $this->option('members')));

        if (DemoNetwork::exists()) {
            if (! $this->option('fresh')) {
                $this->error('Un réseau de démonstration existe déjà. Ajoutez --fresh pour le remplacer, ou --purge pour le supprimer.');

                return self::FAILURE;
            }

            DemoNetwork::purge();
        }

        $this->info("Création de {$members} membres et de leur activité…");
        $accounts = (new DemoNetwork)->build($members, $password);

        $this->table(['Rôle', 'E-mail'], collect($accounts)->map(fn (string $role, string $email): array => [$role, $email])->values()->all());
        $this->line('Mot de passe : celui passé avec --password'.($this->option('password') ? '' : ' (par défaut : SEED_USER_PASSWORD)').'.');
        $this->line('Les autres membres : membre1@'.DemoNetwork::DOMAIN.', membre2@… ; les inscriptions en attente : demande1@'.DemoNetwork::DOMAIN.', …');
        $this->line('Tout supprimer : php artisan shita:demo --purge');

        return self::SUCCESS;
    }
}
