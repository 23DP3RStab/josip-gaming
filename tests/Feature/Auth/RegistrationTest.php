<?php

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register with valid credentials', function () {
    $response = $this->post('/register', [
        'name' => 'Test_Player',
        'email' => 'player@example.com',
        'password' => 'StrongPass1!',
        'password_confirmation' => 'StrongPass1!',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('registration rejects weak passwords and spaces in username', function () {
    $response = $this->post('/register', [
        'name' => 'Invalid Name',
        'email' => 'weak@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors(['name', 'password']);
});
