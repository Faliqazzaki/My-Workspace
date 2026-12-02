<?php

use App\Models\User;

it('mengembalikan 404 untuk route Fortify dan settings yang dinonaktifkan (tamu)', function (string $uri) {
    $this->get($uri)->assertNotFound();
})->with([
    '/login',
    '/register',
    '/forgot-password',
    '/reset-password',
    '/email/verify',
    '/two-factor-challenge',
    '/user/two-factor-authentication',
    '/settings',
    '/settings/profile',
    '/settings/password',
    '/settings/appearance',
    '/settings/two-factor',
    '/dashboard',
]);

it('mengembalikan 404 untuk route yang dinonaktifkan walau sudah login sebagai admin', function (string $uri) {
    $this->actingAs(adminUser())
        ->get($uri)
        ->assertNotFound();
})->with([
    '/register',
    '/settings/profile',
    '/settings/password',
    '/dashboard',
]);

it('POST /register tidak membuat user dan tidak menampilkan form', function () {
    $before = User::count();

    $this->post('/register', [
        'name' => 'Pendaftar Baru',
        'email' => 'pendaftar@example.test',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ])->assertNotFound();

    expect(User::count())->toBe($before)
        ->and(User::where('email', 'pendaftar@example.test')->exists())->toBeFalse();
});

it('middleware admin.auth menolak user yang bukan admin', function () {
    $user = User::factory()->create(['is_admin' => false]);

    $this->actingAs($user)
        ->get('/admin')
        ->assertRedirect(route('home'));
});

it('membatasi percobaan login admin dengan throttle 10,1', function () {
    adminUser(['username' => 'my-workspace', 'password' => 'admin123']);

    for ($i = 0; $i < 10; $i++) {
        $this->post('/masuk', [
            'username' => 'my-workspace',
            'password' => 'salah',
        ])->assertSessionHasErrors('username');
    }

    $this->post('/masuk', [
        'username' => 'my-workspace',
        'password' => 'salah',
    ])->assertStatus(429);
});
