<?php

declare(strict_types=1);

use App\Domain\School\Models\School;
use App\Models\User;
use App\Support\Enums\UserRole;
use Illuminate\Support\Facades\Hash;

function userPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Karim Uddin',
        'email' => 'karim@example.com',
        'mobile' => '০১৯১১২২৩৩৪৪',
        'role' => 'teacher',
        'password' => 'first-pass-1',
        'password_confirmation' => 'first-pass-1',
    ], $overrides);
}

describe('user management authorization', function (): void {
    test('owner can open the user pages', function (): void {
        $school = School::factory()->create();
        $owner = schoolUser(UserRole::Owner, $school);
        $teacher = schoolUser(UserRole::Teacher, $school);

        $this->actingAs($owner)->get('/users')->assertOk()->assertSee($teacher->name);
        $this->actingAs($owner)->get('/users/create')->assertOk();
        $this->actingAs($owner)->get("/users/{$teacher->id}/edit")->assertOk();
    });

    test('other roles are denied', function (UserRole $role): void {
        $school = School::factory()->create();
        $user = schoolUser($role, $school);
        $target = schoolUser(UserRole::Parent, $school);

        $this->actingAs($user)->get('/users')->assertForbidden();
        $this->actingAs($user)->get('/users/create')->assertForbidden();
        $this->actingAs($user)->post('/users', userPayload())->assertForbidden();
        $this->actingAs($user)->get("/users/{$target->id}/edit")->assertForbidden();
        $this->actingAs($user)->put("/users/{$target->id}", userPayload())->assertForbidden();
        $this->actingAs($user)->post("/users/{$target->id}/toggle")->assertForbidden();
        $this->actingAs($user)->put("/users/{$target->id}/password", ['password' => 'x-new-pass-1', 'password_confirmation' => 'x-new-pass-1'])->assertForbidden();
    })->with([UserRole::Teacher, UserRole::Accountant, UserRole::Parent]);

    test('users of another school are not reachable', function (): void {
        $owner = schoolUser(UserRole::Owner);
        $stranger = schoolUser(UserRole::Teacher);

        $this->actingAs($owner)->get('/users')->assertOk()->assertDontSee($stranger->email);
        $this->actingAs($owner)->get("/users/{$stranger->id}/edit")->assertNotFound();
        $this->actingAs($owner)->put("/users/{$stranger->id}", userPayload())->assertNotFound();
        $this->actingAs($owner)->post("/users/{$stranger->id}/toggle")->assertNotFound();
    });

    test('the menu shows users and settings to the owner only', function (): void {
        $school = School::factory()->create();
        $owner = schoolUser(UserRole::Owner, $school);
        $teacher = schoolUser(UserRole::Teacher, $school);

        $this->actingAs($owner)->get('/dashboard')->assertOk()
            ->assertSee(route('users.index'), false)
            ->assertSee(route('settings.edit'), false);

        $this->actingAs($teacher)->get('/dashboard')->assertOk()
            ->assertDontSee(route('users.index'), false)
            ->assertDontSee(route('settings.edit'), false);
    });
});

describe('user management actions', function (): void {
    test('owner adds a teacher who can then log in', function (): void {
        $owner = schoolUser(UserRole::Owner);

        $this->actingAs($owner)->post('/users', userPayload())
            ->assertRedirect('/users')->assertSessionHasNoErrors();

        $created = User::where('email', 'karim@example.com')->firstOrFail();
        expect($created->school_id)->toBe($owner->school_id)
            ->and($created->role)->toBe(UserRole::Teacher)
            ->and($created->mobile)->toBe('01911223344')
            ->and($created->hasRole('teacher'))->toBeTrue()
            ->and(Hash::check('first-pass-1', $created->password))->toBeTrue();
    });

    test('owner cannot create another owner or a super admin', function (string $role): void {
        $owner = schoolUser(UserRole::Owner);

        $this->actingAs($owner)->post('/users', userPayload(['role' => $role]))->assertSessionHasErrors('role');
    })->with(['owner', 'super_admin']);

    test('a parent account needs a mobile so it can see the children', function (): void {
        $owner = schoolUser(UserRole::Owner);

        $this->actingAs($owner)->post('/users', userPayload(['role' => 'parent', 'mobile' => '', 'email' => '']))
            ->assertSessionHasErrors('mobile');
    });

    test('list can be filtered by role and searched', function (): void {
        $school = School::factory()->create();
        $owner = schoolUser(UserRole::Owner, $school);
        $teacher = schoolUser(UserRole::Teacher, $school);
        $teacher->forceFill(['name' => 'Alpha Teacher'])->save();
        $accountant = schoolUser(UserRole::Accountant, $school);
        $accountant->forceFill(['name' => 'Beta Accountant'])->save();

        $this->actingAs($owner)->get('/users?role=teacher')->assertOk()
            ->assertSee('Alpha Teacher')->assertDontSee('Beta Accountant');

        $this->actingAs($owner)->get('/users?search=Beta')->assertOk()
            ->assertSee('Beta Accountant')->assertDontSee('Alpha Teacher');
    });

    test('owner changes a role and permissions follow', function (): void {
        $school = School::factory()->create();
        $owner = schoolUser(UserRole::Owner, $school);
        $user = schoolUser(UserRole::Teacher, $school);

        $this->actingAs($owner)->put("/users/{$user->id}", userPayload([
            'role' => 'accountant', 'email' => $user->email, 'password' => '', 'password_confirmation' => '',
        ]))->assertRedirect('/users')->assertSessionHasNoErrors();

        $user->refresh();
        expect($user->role)->toBe(UserRole::Accountant)
            ->and($user->can('collect-fees'))->toBeTrue()
            ->and($user->can('take-attendance'))->toBeFalse();
    });

    test('owner cannot edit or turn off their own account here', function (): void {
        $owner = schoolUser(UserRole::Owner);

        $this->actingAs($owner)->get("/users/{$owner->id}/edit")->assertForbidden();
        $this->actingAs($owner)->post("/users/{$owner->id}/toggle")->assertForbidden();
        expect($owner->refresh()->is_active)->toBeTrue();
    });

    test('owner turns a user off and on again', function (): void {
        $school = School::factory()->create();
        $owner = schoolUser(UserRole::Owner, $school);
        $user = schoolUser(UserRole::Teacher, $school);

        $this->actingAs($owner)->post("/users/{$user->id}/toggle")->assertRedirect();
        expect($user->refresh()->is_active)->toBeFalse();

        $this->actingAs($owner)->post("/users/{$user->id}/toggle")->assertRedirect();
        expect($user->refresh()->is_active)->toBeTrue();
    });

    test('owner resets a user password', function (): void {
        $school = School::factory()->create();
        $owner = schoolUser(UserRole::Owner, $school);
        $user = schoolUser(UserRole::Parent, $school);

        $this->actingAs($owner)->put("/users/{$user->id}/password", [
            'password' => 'reset-pass-9',
            'password_confirmation' => 'reset-pass-9',
        ])->assertRedirect()->assertSessionHasNoErrors();

        expect(Hash::check('reset-pass-9', $user->refresh()->password))->toBeTrue();
    });
});
