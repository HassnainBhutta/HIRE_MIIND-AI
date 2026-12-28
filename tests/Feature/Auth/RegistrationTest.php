<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response
            ->assertStatus(200)
            ->assertSee('Job Seeker')
            ->assertSee('Company')
            ->assertSee('Company Name');
    }

    public function test_new_users_can_register(): void
    {
        Config::set('services.mailjet.api_key', '');
        Config::set('services.mailjet.secret_key', '');

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'role' => 'candidate',
            'company_name' => 'Should Be Ignored',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertSame('candidate', $user->role);
        $this->assertNull($user->company_name);
        $this->assertNull($user->email_verified_at);
        $this->assertNotNull($user->registration_otp);
        $response->assertRedirect(route('otp.notice'));
    }

    public function test_recruiter_can_register_with_company_name_and_redirects_to_otp(): void
    {
        Config::set('services.mailjet.api_key', '');
        Config::set('services.mailjet.secret_key', '');

        $response = $this->post('/register', [
            'name' => 'Hiring Manager',
            'email' => 'hr@acme.test',
            'role' => 'recruiter',
            'company_name' => 'Acme Hiring Corp',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $user = User::where('email', 'hr@acme.test')->firstOrFail();
        $this->assertSame('recruiter', $user->role);
        $this->assertSame('Acme Hiring Corp', $user->company_name);
        $this->assertNull($user->email_verified_at);
        $response->assertRedirect(route('otp.notice'));
    }

    public function test_recruiter_registration_requires_company_name(): void
    {
        $this->post('/register', [
            'name' => 'Hiring Manager',
            'email' => 'hr-missing@acme.test',
            'role' => 'recruiter',
            'company_name' => '',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('company_name');

        $this->assertGuest();
    }

    public function test_users_cannot_self_register_as_admin(): void
    {
        $this->post('/register', [
            'name' => 'Sneaky User',
            'email' => 'sneaky@example.test',
            'role' => 'admin',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('role');

        $this->assertGuest();
    }
}
