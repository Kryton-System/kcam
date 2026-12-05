<?php

declare(strict_types=1);

use App\Support\Enums\UserRole;

test('guests visiting the home page see the school landing page in English without pricing', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('lang="en"', false)
        ->assertSee(__('home.hero.heading'))
        ->assertSee('images/features/dashboards.webp')
        ->assertSee(route('login'))
        ->assertDontSee('id="pricing"', false)
        ->assertDontSee('BDT 600')
        ->assertDontSee('BDT 1,200');
});

test('home page works in Bangla and shows registration only when open', function (): void {
    config()->set('kcam.mode', 'multi');
    $this->get(route('locale.switch', 'bn'));

    $this->get('/')
        ->assertOk()
        ->assertSee('lang="bn"', false)
        ->assertSee('কাগজের রেজিস্টার')
        ->assertSee(route('register'));

    config()->set('kcam.mode', 'single');

    $this->get('/')
        ->assertOk()
        ->assertDontSee(route('register'));
});

test('authenticated users visiting the home page are redirected to dashboard', function (): void {
    $this->actingAs(schoolUser(UserRole::Owner))
        ->get('/')
        ->assertRedirect(route('dashboard'));
});
