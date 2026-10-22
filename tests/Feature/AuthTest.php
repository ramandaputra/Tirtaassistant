<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200)
            ->assertSee('Login Knowledge Base')
            ->assertSee('TirtAssistant')
            ->assertDontSee('Admin');
    }

    public function test_admin_user_can_authenticate_with_provided_credentials(): void
    {
        $this->seed(AdminUserSeeder::class);

        $response = $this->post('/login', [
            'username' => 'admin',
            'password' => 'Admin.123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/knowledge-base');
    }

    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        $this->seed(AdminUserSeeder::class);

        $response = $this->post('/login', [
            'username' => 'admin',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('username');
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create([
            'username' => 'admin',
        ]);

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_visiting_login_page_is_redirected_to_knowledge_base(): void
    {
        $user = User::factory()->create([
            'username' => 'admin',
        ]);

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect('/knowledge-base');
    }
}
