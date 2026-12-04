<?php

namespace Tests\Feature\Connect;

use App\Enums\AccountStatus;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_first_administrator_is_created_from_the_command_line(): void
    {
        $this->artisan('shita:admin', ['email' => 'Equipe@Shita.ma', '--name' => 'Équipe Shita'])
            ->expectsQuestion('Mot de passe', 'un-mot-de-passe-solide')
            ->assertSuccessful();

        $admin = User::query()->where('email', 'equipe@shita.ma')->sole();
        $this->assertTrue($admin->is_admin);
        $this->assertSame(AccountStatus::Approved, $admin->status);
        $this->assertNotNull($admin->email_verified_at);

        $this->actingAs($admin)->get(route('admin.members.index'))->assertOk();
    }

    public function test_an_existing_member_can_be_promoted_and_keeps_their_password(): void
    {
        $member = User::factory()->pending()->create(['email' => 'salma@shita.ma']);
        $hash = $member->password;

        $this->artisan('shita:admin', ['email' => 'salma@shita.ma'])->assertSuccessful();

        $member->refresh();
        $this->assertTrue($member->is_admin);
        $this->assertTrue($member->isApproved());
        $this->assertSame($hash, $member->password);
    }

    public function test_an_invalid_address_is_refused(): void
    {
        $this->artisan('shita:admin', ['email' => 'pas-une-adresse'])->assertFailed();
        $this->assertSame(0, User::query()->count());
    }

    public function test_demo_accounts_are_never_installed_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

        $this->assertSame(0, User::query()->count());
    }
}
