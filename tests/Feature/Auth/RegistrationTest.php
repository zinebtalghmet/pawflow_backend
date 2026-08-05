<?php

use App\Enums\UserRole;
use App\Models\User;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'first_name' => 'Test',
        'last_name' => 'User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('public registration always creates an owner', function () {
    // US-01 : le rôle n'est pas exposé au formulaire ; tenter de le forcer
    // ne doit pas permettre de s'auto-promouvoir vétérinaire.
    $this->post('/register', [
        'first_name' => 'Test',
        'last_name' => 'User',
        'email' => 'owner@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'veterinarian',
    ]);

    expect(User::where('email', 'owner@example.com')->first()->role)
        ->toBe(UserRole::Owner);
});

test('registration requires first and last name', function () {
    $response = $this->from('/register')->post('/register', [
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors(['first_name', 'last_name']);
    $this->assertGuest();
});
