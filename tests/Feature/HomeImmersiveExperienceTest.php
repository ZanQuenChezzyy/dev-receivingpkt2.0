<?php

use App\Models\User;

test('guest home renders immersive stage and only public scene chapters', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('data-immersive-root', false)
        ->assertSee('id="immersive-stage"', false)
        ->assertSee('data-scene-chapter="0"', false)
        ->assertSee('data-scene-chapter="1"', false)
        ->assertSee('data-scene-chapter="2"', false)
        ->assertSee('data-scene-chapter="5"', false)
        ->assertSee('data-scene-chapter="6"', false)
        ->assertDontSee('data-scene-chapter="3"', false)
        ->assertDontSee('data-scene-chapter="4"', false)
        ->assertSee('Mode Ringan')
        ->assertSee('Lewati Animasi')
        ->assertSee('home-immersive', false);
});

test('authenticated home exposes receiving workflow chapters 3 and 4', function (): void {
    $user = new User(['name' => 'Penguji Beranda']);

    $this->actingAs($user)
        ->get('/')
        ->assertOk()
        ->assertSee('data-scene-chapter="3"', false)
        ->assertSee('data-scene-chapter="4"', false);
});

test('immersive upgrade keeps every existing anchor and tour target', function (): void {
    $user = new User(['name' => 'Penguji Beranda']);
    $response = $this->actingAs($user)->get('/');

    $response->assertOk();

    foreach (['unit-ppp', 'alur-kerja-ppp', 'fitur-layanan', 'alur-proses', 'alur-barang-tolak', 'tipe-material'] as $anchor) {
        $response->assertSee('id="'.$anchor.'"', false);
    }

    $response->assertSee('startAiTour', false);
});

test('immersive assets are not loaded on other frontend pages', function (): void {
    $this->get(route('frontend.vendor.tracking'))
        ->assertOk()
        ->assertDontSee('home-immersive', false)
        ->assertDontSee('id="immersive-stage"', false);
});

test('layout does not trap fixed immersive controls inside main stacking context and avoids noscript style trap for wire:navigate', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('<main class="flex-grow relative">', false)
        ->assertSee('id="immersive-controls"', false)
        ->assertDontSee('<noscript>', false);

    $css = file_get_contents(resource_path('css/immersive.css'));
    expect($css)->not->toContain('contain: strict')
        ->and($css)->toContain('html:not(.immersive-active) .immersive-hero-stage');
});
