<?php

declare(strict_types=1);

it('shows the public features page in English', function (): void {
    $this->get(route('features'))
        ->assertOk()
        ->assertSee(__('features.heading'))
        ->assertSee(__('features.groups.fees.title'))
        ->assertSee(__('features.groups.certificates.title'))
        ->assertSee(__('features.soon'));
});

it('shows the features page in Bangla', function (): void {
    $this->withSession(['locale' => 'bn'])
        ->get(route('features'))
        ->assertOk()
        ->assertSee('ফিচারসমূহ');
});

it('opens the features page under a language prefix and remembers the language', function (): void {
    $this->get('/en/features')
        ->assertRedirect(route('features'))
        ->assertSessionHas('locale', 'en');

    $this->get('/bn/features')
        ->assertRedirect(route('features'))
        ->assertSessionHas('locale', 'bn');
});

it('returns 404 for an unsupported language prefix on the features page', function (): void {
    $this->get('/fr/features')->assertNotFound();
});

it('links to the features page from the home page', function (): void {
    $this->get(route('home'))->assertOk()->assertSee(route('features'));
});
