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

test('owners get a More menu so every admin module stays reachable on a phone', function (): void {
    $owner = schoolUser(UserRole::Owner);

    $this->actingAs($owner)->get(route('students.index'))
        ->assertOk()
        ->assertSee('id="mobile-more-menu"', false)
        ->assertSee(route('transport.index'), false)
        ->assertSee(route('payroll.index'), false);
});

test('teachers and accountants fit their tabs in the bottom nav without a More menu', function (): void {
    $this->actingAs(schoolUser(UserRole::Teacher))->get(route('attendance.index'))
        ->assertOk()
        ->assertDontSee('id="mobile-more-menu"', false);

    $this->actingAs(schoolUser(UserRole::Accountant))->get(route('accounts.index'))
        ->assertOk()
        ->assertDontSee('id="mobile-more-menu"', false);
});
