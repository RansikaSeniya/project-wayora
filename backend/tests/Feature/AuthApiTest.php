<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_pet_parent_can_register_login_fetch_profile_and_logout(): void
    {
        $registerResponse = $this->postJson('/api/register', [
            'name' => 'Nimal Perera',
            'email' => 'nimal@wayorapets.com',
            'password' => 'password123',
            'pet_name' => 'Luna',
            'pet_type' => 'cat',
        ]);

        $registerResponse
            ->assertCreated()
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'name', 'email', 'pet_name', 'pet_type'],
                'token',
            ])
            ->assertJsonPath('user.pet_name', 'Luna')
            ->assertJsonPath('user.pet_type', 'cat');

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'nimal@wayorapets.com',
            'password' => 'password123',
        ]);

        $loginResponse
            ->assertOk()
            ->assertJsonStructure(['message', 'user', 'token']);

        $token = $loginResponse->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('user.email', 'nimal@wayorapets.com');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout')
            ->assertOk();
    }

    public function test_login_fails_with_invalid_password(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Kasun Silva',
            'email' => 'kasun@wayorapets.com',
            'password' => 'password123',
            'pet_name' => 'Cooper',
            'pet_type' => 'dog',
        ])->assertCreated();

        $this->postJson('/api/login', [
            'email' => 'kasun@wayorapets.com',
            'password' => 'wrongpassword',
        ])->assertUnauthorized();
    }
}
