<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    use RefreshDatabase;

    private AuthService $authService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authService = app(AuthService::class);

        // Важно для тестов, где используется сессия
        if (!request()->hasSession()) {
            request()->setLaravelSession(app('session.store'));
        }
    }

    public function test_it_can_register_a_new_user(): void
    {
        $data = [
            'first_name' => 'Камилла',
            'last_name'  => 'Адыева',
            'email'      => 'kamilla@example.com',
            'password'   => 'secret123',
        ];

        $user = $this->authService->register($data);

        $this->assertInstanceOf(User::class, $user);
        $this->assertEquals('kamilla@example.com', $user->email);
        $this->assertEquals('Камилла', $user->first_name);
        $this->assertTrue($user->is_active);
        $this->assertDatabaseHas('users', ['email' => 'kamilla@example.com']);
    }

    public function test_it_can_login_with_correct_credentials(): void
    {
        User::create([
            'first_name' => 'Test',
            'last_name'  => 'User',
            'email'      => 'test@example.com',
            'password'   => bcrypt('secret123'),
            'is_active'  => true,
        ]);

        $loggedIn = $this->authService->login('test@example.com', 'secret123');

        $this->assertInstanceOf(User::class, $loggedIn);
        $this->assertEquals('test@example.com', $loggedIn->email);
    }

    public function test_it_throws_exception_with_wrong_password(): void
    {
        User::create([
            'first_name' => 'Test',
            'last_name'  => 'User',
            'email'      => 'test@example.com',
            'password'   => bcrypt('correct-password'),
            'is_active'  => true,
        ]);

        $this->expectException(ValidationException::class);

        $this->authService->login('test@example.com', 'wrong-password');
    }

    public function test_it_throws_exception_for_inactive_user(): void
    {
        User::create([
            'first_name' => 'Blocked',
            'last_name'  => 'User',
            'email'      => 'blocked@example.com',
            'password'   => bcrypt('secret123'),
            'is_active'  => false,
        ]);

        $this->expectException(ValidationException::class);

        $this->authService->login('blocked@example.com', 'secret123');
    }
}
