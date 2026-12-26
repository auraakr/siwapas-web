<?php

use App\Models\User;

test('there is no public registration page', function () {
    $this->get('/register')->assertNotFound();
});

test('nobody can register an account, whatever the request says', function () {
    $this->post('/register', [
        'name' => 'Nakal',
        'email' => 'nakal@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'owner',
    ])->assertStatus(404);

    $this->assertGuest();
    expect(User::where('email', 'nakal@example.com')->exists())->toBeFalse();
});

test('the login page offers no sign-up link', function () {
    $this->get(route('login'))->assertOk()->assertDontSee('Daftar');
});
