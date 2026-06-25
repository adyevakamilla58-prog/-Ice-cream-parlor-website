<?php

namespace Tests\Unit\Models;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_can_create_a_user(): void
    {
        $user = User::create([
            'first_name' => 'Камилла',
            'last_name'  => 'Адыева',
            'email'      => 'test@example.com',
            'password'   => 'secret123',
            'role'       => 'user',
            'is_active'  => true,
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'first_name' => 'Камилла',
        ]);

        $this->assertInstanceOf(User::class, $user);
    }

    public function test_it_has_full_name_attribute(): void
    {
        $user = User::create([
            'first_name' => 'Камилла',
            'last_name'  => 'Адыева',
            'email'      => 'fullname@example.com',
            'password'   => 'secret123',
        ]);

        $this->assertEquals('Камилла Адыева', $user->full_name);
    }

    public function test_it_can_check_if_user_is_oauth(): void
    {
        $regularUser = User::create([
            'first_name' => 'Regular',
            'last_name'  => 'User',
            'email'      => 'regular@example.com',
            'password'   => 'secret',
        ]);

        $oauthUser = User::create([
            'first_name'  => 'OAuth',
            'last_name'   => 'User',
            'email'       => 'oauth@example.com',
            'password'    => 'secret',
            'provider'    => 'google',
            'provider_id' => '123456',
        ]);

        $this->assertFalse($regularUser->isOAuthUser());
        $this->assertTrue($oauthUser->isOAuthUser());
    }
}
