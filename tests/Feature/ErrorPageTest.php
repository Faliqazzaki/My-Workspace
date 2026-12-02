<?php

use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    config(['app.debug' => false]);
});

it('merender halaman error 404 untuk tamu', function () {
    $this->withHeaders(['X-Inertia' => true])
        ->get('/tidak-ada')
        ->assertStatus(404)
        ->assertJsonPath('component', 'error')
        ->assertJsonPath('props.status', 404)
        ->assertJsonPath('props.homeUrl', '/');
});

it('merender halaman error 404 untuk admin dengan tautan Beranda admin', function () {
    $this->actingAs(adminUser())
        ->withHeaders(['X-Inertia' => true])
        ->get('/tidak-ada')
        ->assertStatus(404)
        ->assertJsonPath('component', 'error')
        ->assertJsonPath('props.status', 404)
        ->assertJsonPath('props.homeUrl', '/admin');
});

it('kunjungan biasa ke URL tak dikenal tetap mengembalikan HTML 404', function () {
    $this->get('/tidak-ada')
        ->assertStatus(404)
        ->assertSee('id="app"', false)
        ->assertSee('error.jsx', false);
});

it('menyembunyikan pesan exception pada halaman 500', function () {
    Route::get('/uji-error-500', function () {
        throw new RuntimeException('RAHASIA_JANGAN_MUNCUL');
    });

    $response = $this->withHeaders(['X-Inertia' => true])->get('/uji-error-500');

    $response->assertStatus(500)
        ->assertJsonPath('component', 'error')
        ->assertJsonPath('props.status', 500);

    expect($response->getContent())->not->toContain('RAHASIA_JANGAN_MUNCUL');
});

it('merender halaman ramah untuk 403, 419, dan 429', function () {
    Route::get('/uji-error-403', fn () => abort(403));
    Route::get('/uji-error-419', fn () => throw new TokenMismatchException);
    Route::get('/uji-error-429', fn () => throw new ThrottleRequestsException);

    foreach (['403', '419', '429'] as $status) {
        $this->withHeaders(['X-Inertia' => true])
            ->get("/uji-error-{$status}")
            ->assertStatus((int) $status)
            ->assertJsonPath('component', 'error')
            ->assertJsonPath('props.status', (int) $status);
    }
});

it('permintaan JSON ke route yang tidak ada tetap menjadi JSON 404', function () {
    $response = $this->withHeaders(['Accept' => 'application/json'])
        ->get('/tidak-ada')
        ->assertStatus(404);

    expect($response->headers->get('X-Inertia'))->toBeNull()
        ->and($response->getContent())->not->toContain('"component":"error"');
});

it('mode debug aktif tidak memakai halaman error kustom', function () {
    config(['app.debug' => true]);

    Route::get('/uji-debug', function () {
        throw new RuntimeException('DEBUG_DETAIL');
    });

    $response = $this->withHeaders(['X-Inertia' => true])->get('/uji-debug');

    $response->assertStatus(500);
    expect($response->getContent())->not->toContain('"component":"error"');
});

it('endpoint JSON yang ada dan aset PWA tetap normal', function () {
    $this->actingAs(adminUser())
        ->withHeaders(['Accept' => 'application/json'])
        ->get('/admin/search?q=ai')
        ->assertOk()
        ->assertJsonStructure(['notes', 'workItems']);

    $this->get('/offline.html')->assertOk();
    $this->get('/sw.js')->assertOk();
});
