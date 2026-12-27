<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create(['role' => 'candidate']);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('jobs.index', absolute: false));
    }

    public function test_login_redirects_each_role_to_its_own_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $recruiter = User::factory()->create(['role' => 'recruiter', 'company_name' => 'TechCorp']);
        $candidate = User::factory()->create(['role' => 'candidate']);

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard', absolute: false));
        $this->post('/logout');

        $this->post('/login', ['email' => $recruiter->email, 'password' => 'password'])
            ->assertRedirect(route('recruiter.dashboard', absolute: false));
        $this->actingAs($recruiter)
            ->get(route('recruiter.dashboard'))
            ->assertOk()
            ->assertSee('Recruiter Dashboard');
        $this->post('/logout');

        $this->post('/login', ['email' => $candidate->email, 'password' => 'password'])
            ->assertRedirect(route('jobs.index', absolute: false));
        $this->actingAs($candidate)
            ->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('My Applications');
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
