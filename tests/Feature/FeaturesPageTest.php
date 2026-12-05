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

it('links to the features page from the home page', function (): void {
    $this->get(route('home'))->assertOk()->assertSee(route('features'));
});
