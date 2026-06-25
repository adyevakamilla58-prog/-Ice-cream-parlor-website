<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_valid_data(): void
    {
        $response = $this->postJson('/api/register', [
            'first_name' => 'Камилла',
            'last_name'  => 'Адыева',
            'email'      => 'kamilla@example.com',
            'password'   => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'first_name', 'last_name', 'email'],
            ]);

        $this->assertDatabaseHas('users', ['email' => 'kamilla@example.com']);
    }

    public function test_user_cannot_register_with_duplicate_email(): void
    {
        User::create([
            'first_name' => 'Existing',
            'last_name'  => 'User',
            'email'      => 'taken@example.com',
            'password'   => bcrypt('secret'),
        ]);

        $response = $this->postJson('/api/register', [
            'first_name' => 'New',
            'last_name'  => 'User',
            'email'      => 'taken@example.com',
            'password'   => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_user_can_login_with_correct_credentials(): void
    {
        User::create([
            'first_name' => 'Test',
            'last_name'  => 'User',
            'email'      => 'test@example.com',
            'password'   => bcrypt('secret123'),
            'is_active'  => true,
        ]);

        $response = $this->withHeaders([
            'Referer' => config('app.url') ?: 'http://localhost',
        ])->postJson('/api/login', [
            'email'    => 'test@example.com',
            'password' => 'secret123',
        ]);

        $response->assertStatus(200)
            ->assertJson(['message' => 'Вход выполнен успешно']);
    }

    public function test_user_cannot_login_with_wrong_password(): void
    {
        User::create([
            'first_name' => 'Test',
            'last_name'  => 'User',
            'email'      => 'test@example.com',
            'password'   => bcrypt('correct-password'),
            'is_active'  => true,
        ]);

        $response = $this->postJson('/api/login', [
            'email'    => 'test@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(422);
    }

    public function test_authenticated_user_can_get_profile(): void
    {
        $user = User::create([
            'first_name' => 'Test',
            'last_name'  => 'User',
            'email'      => 'profile@example.com',
            'password'   => bcrypt('secret'),
            'is_active'  => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/user');

        $response->assertStatus(200)
            ->assertJson(['email' => 'profile@example.com']);
    }

    public function test_unauthenticated_user_cannot_get_profile(): void
    {
        $response = $this->getJson('/api/user');

        $response->assertStatus(401);
    }
}
