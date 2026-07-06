<?php

use App\Models\User;

test('guests are redirected to the login page from home', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the home page', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->get('/');

    $response->assertStatus(200);
});
