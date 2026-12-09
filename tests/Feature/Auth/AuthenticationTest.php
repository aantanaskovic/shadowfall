<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('displays the login page', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Welcome back')
        ->assertSee('Enter the realm')
        ->assertSee('email')
        ->assertSee('password');
});

it('displays the registration page', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('SHADOWFALL')
        ->assertSee('Begin your journey')
        ->assertSee('name')
        ->assertSee('email')
        ->assertSee('password');
});

it('registers a new user and redirects to the game', function () {
    $this->post('/register', [
        'name' => 'Arin',
        'email' => 'arin@example.com',
        'password' => 'StrongPassword123!',
        'password_confirmation' => 'StrongPassword123!',
    ])->assertRedirect('/game');

    $user = User::query()
        ->where('email', 'arin@example.com')
        ->firstOrFail();

    expect($user->name)->toBe('Arin')
        ->and(Hash::check('StrongPassword123!', $user->password))->toBeTrue();

    $this->assertAuthenticatedAs($user);
});

it('rejects registration with an existing email address', function () {
    User::factory()->create([
        'email' => 'arin@example.com',
    ]);

    $this->from('/register')
        ->post('/register', [
            'name' => 'Arin',
            'email' => 'arin@example.com',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])
        ->assertRedirect('/register')
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('logs in a user with valid credentials', function () {
    $user = User::factory()->create([
        'email' => 'arin@example.com',
        'password' => Hash::make('StrongPassword123!'),
    ]);

    $this->post('/login', [
        'email' => 'arin@example.com',
        'password' => 'StrongPassword123!',
    ])->assertRedirect('/game');

    $this->assertAuthenticatedAs($user);
});

it('rejects login with invalid credentials', function () {
    User::factory()->create([
        'email' => 'arin@example.com',
        'password' => Hash::make('StrongPassword123!'),
    ]);

    $this->from('/login')
        ->post('/login', [
            'email' => 'arin@example.com',
            'password' => 'WrongPassword123!',
        ])
        ->assertRedirect('/login')
        ->assertSessionHasErrors();

    $this->assertGuest();
});

it('logs out an authenticated user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/logout')
        ->assertRedirect('/');

    $this->assertGuest();
});

it('redirects guests to login when accessing the game', function () {
    $this->get('/game')
        ->assertRedirect('/login');
});
