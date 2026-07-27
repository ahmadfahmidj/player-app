<?php

use App\Models\User;

test('guests are redirected from horizon to login', function () {
    $this->get('/horizon')->assertRedirect(route('login'));
});

test('seeded admin can view horizon', function () {
    $this->actingAs(User::factory()->create([
        'email' => 'admin@hospital.local',
    ]));

    $this->get('/horizon')->assertOk();
});

test('other authenticated users cannot view horizon', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/horizon')->assertForbidden();
});
