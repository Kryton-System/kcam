<?php

declare(strict_types=1);

use App\Domain\School\Models\School;
use App\Support\Enums\UserRole;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function settingsPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Sunflower Kindergarten',
        'name_bn' => 'সূর্যমুখী কিন্ডারগার্টেন',
        'eiin' => '১২৩৪৫৬',
        'phone' => '01711000111',
        'email' => 'office@sunflower.test',
        'address' => 'Mirpur, Dhaka',
        'address_bn' => 'মিরপুর, ঢাকা',
    ], $overrides);
}

test('owner opens and saves the school settings', function (): void {
    $owner = schoolUser(UserRole::Owner);

    $this->actingAs($owner)->get('/settings')->assertOk();

    $this->actingAs($owner)->put('/settings', settingsPayload())
        ->assertRedirect('/settings')->assertSessionHasNoErrors();

    $school = School::find($owner->school_id);
    expect($school->name)->toBe('Sunflower Kindergarten')
        ->and($school->name_bn)->toBe('সূর্যমুখী কিন্ডারগার্টেন')
        ->and($school->eiin)->toBe('123456')
        ->and($school->address_bn)->toBe('মিরপুর, ঢাকা');
});

test('other roles cannot open or save settings', function (UserRole $role): void {
    $user = schoolUser($role);

    $this->actingAs($user)->get('/settings')->assertForbidden();
    $this->actingAs($user)->put('/settings', settingsPayload())->assertForbidden();
})->with([UserRole::Teacher, UserRole::Accountant, UserRole::Parent]);

test('settings cannot change plan or status', function (): void {
    $owner = schoolUser(UserRole::Owner);
    $before = School::find($owner->school_id);

    $this->actingAs($owner)->put('/settings', settingsPayload(['plan_id' => 'enterprise', 'status' => 'suspended']))
        ->assertSessionHasNoErrors();

    $after = School::find($owner->school_id);
    expect($after->plan_id)->toBe($before->plan_id)->and($after->status)->toBe($before->status);
});

test('a name is required', function (): void {
    $owner = schoolUser(UserRole::Owner);

    $this->actingAs($owner)->put('/settings', settingsPayload(['name' => '']))->assertSessionHasErrors('name');
});

test('owner uploads a logo that the school users can fetch', function (): void {
    Storage::fake('local');
    $school = School::factory()->create();
    $owner = schoolUser(UserRole::Owner, $school);
    $teacher = schoolUser(UserRole::Teacher, $school);

    $this->actingAs($owner)->put('/settings', settingsPayload([
        'logo' => UploadedFile::fake()->image('logo.png', 120, 120),
    ]))->assertSessionHasNoErrors();

    $path = School::find($school->id)->logo;
    Storage::disk('local')->assertExists($path);

    $this->actingAs($teacher)->get('/settings/logo')->assertOk();
});

test('owner sets the head teacher name and signature, and replacing it removes the old file', function (): void {
    Storage::fake('local');
    $school = School::factory()->create();
    $owner = schoolUser(UserRole::Owner, $school);

    $this->actingAs($owner)->put('/settings', settingsPayload([
        'principal_name' => 'Rokeya Begum',
        'principal_signature' => UploadedFile::fake()->image('sign.png', 300, 100),
    ]))->assertSessionHasNoErrors();

    $first = School::find($school->id);
    expect($first->principal_name)->toBe('Rokeya Begum')
        ->and($first->signatureDataUri())->toStartWith('data:image/png;base64,');

    $this->actingAs($owner)->put('/settings', settingsPayload([
        'principal_signature' => UploadedFile::fake()->image('sign2.png', 300, 100),
    ]))->assertSessionHasNoErrors();

    Storage::disk('local')->assertMissing($first->principal_signature);
    Storage::disk('local')->assertExists(School::find($school->id)->principal_signature);
});

test('the signature must be an image', function (): void {
    $school = School::factory()->create();

    $this->actingAs(schoolUser(UserRole::Owner, $school))->put('/settings', settingsPayload([
        'principal_signature' => UploadedFile::fake()->create('sign.pdf', 20, 'application/pdf'),
    ]))->assertSessionHasErrors('principal_signature');
});
