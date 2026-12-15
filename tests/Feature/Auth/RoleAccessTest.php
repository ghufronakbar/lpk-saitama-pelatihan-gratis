<?php

use App\Models\User;

test('tamu diarahkan ke login dari area peserta dan admin', function (string $path) {
    $this->get($path)->assertRedirect(route('login'));
})->with(['/form', '/dashboard', '/settings/profile']);

test('peserta bisa membuka formulir', function () {
    $this->actingAs(User::factory()->create())->get('/form')->assertOk();
});

test('peserta yang membuka dashboard diarahkan ke formulir', function () {
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertRedirect('/form');
});

test('admin bisa membuka dashboard', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertOk();
});

test('admin yang membuka formulir diarahkan ke dashboard', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/form')->assertRedirect('/dashboard');
});

test('data user yang dibagikan ke frontend dibatasi', function () {
    $this->actingAs(User::factory()->create())->get('/form')
        ->assertInertia(fn ($page) => $page
            ->has('auth.user', fn ($user) => $user
                ->hasAll(['id', 'name', 'email', 'phone', 'role'])
                ->missing('password')
                ->missing('remember_token')
                ->missing('created_at'))
            ->has('lpk.whatsapp'));
});
