<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\postJson;
use function Pest\Laravel\getJson;

describe('Authentication', function () {
    test('user can register with valid data', function () {
        $response = postJson('/api/auth/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'name', 'email', 'created_at'],
                'token',
                'token_type',
            ])
            ->assertJson([
                'message' => 'Registration successful',
                'token_type' => 'Bearer',
            ]);

        expect(User::where('email', 'test@example.com')->exists())->toBeTrue();
    });

    test('registration validates required fields', function () {
        $response = postJson('/api/auth/register', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    });

    test('registration validates email format', function () {
        $response = postJson('/api/auth/register', [
            'name' => 'Test User',
            'email' => 'invalid-email',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    });

    test('registration validates email uniqueness', function () {
        User::factory()->create(['email' => 'existing@example.com']);

        $response = postJson('/api/auth/register', [
            'name' => 'Test User',
            'email' => 'existing@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    });

    test('registration validates password confirmation', function () {
        $response = postJson('/api/auth/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'DifferentPassword123!',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    });

    test('user can login with valid credentials', function () {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'name', 'email'],
                'token',
                'token_type',
            ])
            ->assertJson([
                'message' => 'Login successful',
                'user' => [
                    'id' => $user->id,
                    'email' => $user->email,
                ],
                'token_type' => 'Bearer',
            ]);
    });

    test('login fails with invalid credentials', function () {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    });

    test('login revokes existing tokens', function () {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        // Create some existing tokens
        $user->createToken('token1');
        $user->createToken('token2');

        expect($user->tokens()->count())->toBe(2);

        // Login should revoke all existing tokens
        postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertStatus(200);

        // Only the new token should exist
        expect($user->fresh()->tokens()->count())->toBe(1);
    });

    test('authenticated user can access protected routes', function () {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = getJson('/api/auth/me', [
            'Authorization' => "Bearer {$token}",
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'user' => [
                    'id' => $user->id,
                    'email' => $user->email,
                ],
            ]);
    });

    test('unauthenticated user cannot access protected routes', function () {
        $response = getJson('/api/auth/me');

        $response->assertStatus(401);
    });

    test('user can logout', function () {
        $user = User::factory()->create();
        $token = $user->createToken('test-token');

        expect($user->tokens()->count())->toBe(1);

        $response = postJson('/api/auth/logout', [], [
            'Authorization' => "Bearer {$token->plainTextToken}",
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Logged out successfully',
            ]);

        expect($user->fresh()->tokens()->count())->toBe(0);
    });

    test('user can logout from all devices', function () {
        $user = User::factory()->create();

        // Create multiple tokens
        $token1 = $user->createToken('token1');
        $user->createToken('token2');
        $user->createToken('token3');

        expect($user->tokens()->count())->toBe(3);

        $response = postJson('/api/auth/logout-all', [], [
            'Authorization' => "Bearer {$token1->plainTextToken}",
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Logged out from all devices successfully',
            ]);

        expect($user->fresh()->tokens()->count())->toBe(0);
    });

    test('token has expiration date', function () {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        $response = postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertStatus(200);

        // Check that the token has an expiration date set
        $token = $user->tokens()->first();
        expect($token->expires_at)->not->toBeNull();
        expect($token->expires_at->isFuture())->toBeTrue();
    });

    test('legacy user route still works', function () {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = getJson('/api/user', [
            'Authorization' => "Bearer {$token}",
        ]);

        $response->assertStatus(200);
        expect($response->json('id'))->toBe($user->id);
    });
});

