<?php

declare(strict_types=1);

test('guests visiting the home page see the school landing page', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee(__('home.hero.heading'))
        ->assertSee(route('login'));
});
