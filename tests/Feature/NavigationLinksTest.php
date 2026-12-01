<?php

declare(strict_types=1);

use App\Support\Enums\UserRole;

function brandLinkPattern(string $href): string
{
    return '/<a href="'.preg_quote($href, '/').'"[^>]*aria-label="'.preg_quote(__('app.name'), '/').'"/u';
}

test('the logo on a guest page links to the home page', function (): void {
    $html = $this->get(route('login'))->assertOk()->getContent();

    expect($html)->toMatch(brandLinkPattern(route('home')));
});

test('the logo in the school workspace links to the dashboard', function (): void {
    $owner = schoolUser(UserRole::Owner);

    $html = $this->actingAs($owner)->get(route('students.index'))->assertOk()->getContent();

    expect($html)->toMatch(brandLinkPattern(route('dashboard')));
});
