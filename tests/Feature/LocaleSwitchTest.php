<?php

declare(strict_types=1);

use App\Domain\School\Models\School;
use App\Domain\School\Models\SchoolClass;
use App\Support\Enums\UserRole;

test('site defaults to English with the English html lang attribute', function (): void {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('lang="en"', false);
});

test('visitor can switch the site to Bangla and it is remembered', function (): void {
    $this->from(route('login'))
        ->get(route('locale.switch', 'bn'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('locale', 'bn');

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('lang="bn"', false);
});

test('visitor can switch back to English', function (): void {
    $this->get(route('locale.switch', 'bn'));
    $this->get(route('locale.switch', 'en'))->assertSessionHas('locale', 'en');

    $this->get(route('login'))->assertSee('lang="en"', false);
});

test('unsupported locales are rejected', function (): void {
    $this->get('/language/fr')->assertNotFound();
});

test('admission page renders in English by default', function (): void {
    $school = School::factory()->create();
    SchoolClass::factory()->create(['school_id' => $school->id]);
    $owner = schoolUser(UserRole::Owner, $school);

    $this->actingAs($owner)->get(route('students.create'))
        ->assertOk()
        ->assertSee('New student admission')
        ->assertSee('BDRIS birth registration number')
        ->assertSee('lang="en"', false)
        ->assertDontSee('নতুন শিক্ষার্থী ভর্তি');
});

test('admission page renders in Bangla after switching language', function (): void {
    $owner = schoolUser(UserRole::Owner);

    $this->actingAs($owner)->get(route('locale.switch', 'bn'));

    $this->actingAs($owner)->get(route('students.create'))
        ->assertOk()
        ->assertSee('নতুন শিক্ষার্থী ভর্তি')
        ->assertSee('জন্ম নিবন্ধন নম্বর (BDRIS)')
        ->assertSee('lang="bn"', false);
});
