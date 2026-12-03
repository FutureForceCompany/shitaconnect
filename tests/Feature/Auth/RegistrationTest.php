<?php

namespace Tests\Feature\Auth;

use App\Enums\AccountStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'profession' => 'doctor',
            'specialty' => 'Cardiologie',
            'license_number' => '123456789',
            'city' => 'Casablanca',
        ]);

        $this->assertAuthenticated();
        $this->assertSame(AccountStatus::Pending, User::firstWhere('email', 'test@example.com')->status);
        $response->assertRedirect(route('feed', absolute: false));
    }

    public function test_a_licence_number_is_required_except_for_students()
    {
        $payload = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'profession' => 'pharmacist',
            'city' => 'Rabat',
        ];

        $this->post(route('register.store'), $payload)->assertSessionHasErrors('license_number');
        $this->assertGuest();

        $this->post(route('register.store'), [...$payload, 'profession' => 'student'])->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_registration_cannot_grant_itself_access()
    {
        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'profession' => 'student',
            'city' => 'Rabat',
            'status' => 'approved',
            'is_admin' => true,
        ]);

        $user = User::firstWhere('email', 'test@example.com');
        $this->assertSame(AccountStatus::Pending, $user->status);
        $this->assertFalse($user->is_admin);
    }
}
