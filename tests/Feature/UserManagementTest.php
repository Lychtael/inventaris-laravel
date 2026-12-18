<?php

use App\Models\User;

test('admin bisa membuat user baru dengan peran pengguna', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/users', [
        'name' => 'Staf Aset',
        'email' => 'staf@example.com',
        'id_peran' => 2,
        'password' => 'password-rahasia',
        'password_confirmation' => 'password-rahasia',
    ])->assertRedirect(route('users.index'));

    $user = User::where('email', 'staf@example.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->id_peran)->toBe(2)
        ->and($user->aktif)->toBeTrue();
});

test('user biasa tidak bisa membuka kelola user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/users')->assertRedirect('/dashboard');
});

test('admin tidak bisa menonaktifkan dirinya sendiri', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->delete("/users/{$admin->id}");

    expect($admin->fresh()->aktif)->toBeTrue();
});

test('admin terakhir tidak bisa diturunkan perannya', function () {
    $admin = User::factory()->admin()->create();
    $adminLain = User::factory()->admin()->create(['aktif' => false]);

    $this->actingAs($admin)->put("/users/{$admin->id}", [
        'name' => $admin->name,
        'email' => $admin->email,
        'id_peran' => 2,
        'aktif' => 1,
    ]);

    expect($admin->fresh()->id_peran)->toBe(User::PERAN_ADMIN);
});

test('user nonaktif tidak bisa login', function () {
    $user = User::factory()->create(['aktif' => false]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password']);

    $this->assertGuest();
});

test('user yang dinonaktifkan saat masih login langsung dikeluarkan', function () {
    $user = User::factory()->create();
    $user->update(['aktif' => false]);

    $this->actingAs($user)->get('/dashboard')->assertRedirect(route('login'));

    $this->assertGuest();
});
