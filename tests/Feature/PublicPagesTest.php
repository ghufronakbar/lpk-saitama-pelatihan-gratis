<?php

use App\Models\User;

test('landing page bisa dibuka tamu dan membawa data kontak', function () {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('landing/index')
            ->where('contact.whatsapp', config('lpk.whatsapp'))
            ->where('contact.address', config('lpk.address'))
            ->where('since', 2013));
});

test('landing page merender meta & Open Graph di HTML server', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('<meta name="robots" content="index, follow">')
        ->toContain('<meta property="og:title" content="'.e(config('lpk.meta.title')).'">')
        ->toContain('<meta property="og:description" content="'.e(config('lpk.meta.description')).'">')
        ->toContain('<meta property="og:image" content="'.asset('og-image.jpg').'">')
        ->toContain('<meta name="twitter:card" content="summary_large_image">')
        ->toContain('<title>Pelatihan Bahasa Jepang Gratis - '.e(config('app.name')).'</title>');
});

test('gambar Open Graph tersedia di public/', function () {
    $path = public_path('og-image.jpg');

    expect(file_exists($path))->toBeTrue();
    [$width, $height] = getimagesize($path);
    expect([$width, $height])->toBe([1200, 630]);
});

test('halaman kebijakan privasi bisa dibuka dan boleh diindeks', function () {
    $response = $this->get('/kebijakan-privasi')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('landing/privacy')
            ->where('legalName', config('lpk.legal_name'))
            ->has('contact.whatsapp'));

    expect($response->getContent())->toContain('<meta name="robots" content="index, follow">');
});

test('halaman selain halaman publik tidak diindeks', function () {
    expect($this->get('/login')->getContent())
        ->toContain('<meta name="robots" content="noindex, nofollow">');

    expect($this->actingAs(User::factory()->create())->get('/form')->getContent())
        ->toContain('<meta name="robots" content="noindex, nofollow">');
});

test('peserta dan admin yang sudah login tetap bisa membuka landing page', function () {
    $this->actingAs(User::factory()->create())->get('/')->assertOk();
    $this->actingAs(User::factory()->admin()->create())->get('/')->assertOk();
});

test('robots.txt menutup area login', function () {
    expect(file_get_contents(public_path('robots.txt')))
        ->toContain('Disallow: /form')
        ->toContain('Disallow: /dashboard')
        ->toContain('Disallow: /settings');
});
