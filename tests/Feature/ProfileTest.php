<?php

declare(strict_types=1);

use App\Domain\School\Models\School;
use App\Models\User;
use App\Support\Enums\UserRole;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

describe('profile page', function (): void {
    test('every role can open its own profile', function (UserRole $role): void {
        $user = schoolUser($role);

        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee($role->label());
    })->with([UserRole::Owner, UserRole::Teacher, UserRole::Accountant, UserRole::Parent]);

    test('guests are redirected to login', function (): void {
        $this->get('/profile')->assertRedirect('/login');
    });

    test('the profile shows shortcuts that match the role', function (): void {
        $teacher = schoolUser(UserRole::Teacher);
        $accountant = schoolUser(UserRole::Accountant);

        $this->actingAs($teacher)->get('/profile')->assertOk()
            ->assertSee(route('attendance.index'), false)
            ->assertDontSee(route('fees.index'), false);

        $this->actingAs($accountant)->get('/profile')->assertOk()
            ->assertSee(route('fees.index'), false)
            ->assertDontSee(route('attendance.index'), false);
    });

    test('the menu links to the profile', function (): void {
        $owner = schoolUser(UserRole::Owner);

        $this->actingAs($owner)->get('/dashboard')->assertOk()->assertSee(route('profile.edit'), false);
    });
});

describe('profile update', function (): void {
    test('a user updates name, email and mobile', function (): void {
        $user = schoolUser(UserRole::Teacher);

        $this->actingAs($user)->put('/profile', [
            'name' => 'Nasrin Akter',
            'email' => 'nasrin@example.com',
            'mobile' => '০১৭১১২২৩৩৪৪',
        ])->assertRedirect('/profile')->assertSessionHasNoErrors();

        $user->refresh();
        expect($user->name)->toBe('Nasrin Akter')
            ->and($user->email)->toBe('nasrin@example.com')
            ->and($user->mobile)->toBe('01711223344');
    });

    test('email and mobile must be unique', function (): void {
        $other = schoolUser(UserRole::Teacher);
        $other->forceFill(['mobile' => '01811223344'])->save();
        $user = schoolUser(UserRole::Teacher);

        $this->actingAs($user)->put('/profile', [
            'name' => 'X',
            'email' => $other->email,
            'mobile' => '01811223344',
        ])->assertSessionHasErrors(['email', 'mobile']);
    });

    test('role and school cannot be changed through the profile', function (): void {
        $user = schoolUser(UserRole::Teacher);
        $schoolId = $user->school_id;

        $this->actingAs($user)->put('/profile', [
            'name' => 'Teacher',
            'email' => $user->email,
            'role' => 'owner',
            'school_id' => 999,
        ])->assertSessionHasNoErrors();

        $user->refresh();
        expect($user->role)->toBe(UserRole::Teacher)->and($user->school_id)->toBe($schoolId);
    });

    test('a user uploads a photo and only signed in users can fetch it', function (): void {
        Storage::fake('local');
        $user = schoolUser(UserRole::Parent);

        $this->actingAs($user)->put('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'mobile' => $user->mobile ?? '01712345678',
            'avatar' => UploadedFile::fake()->image('me.jpg', 200, 200),
        ])->assertSessionHasNoErrors();

        $path = $user->refresh()->avatar;
        expect($path)->not->toBeNull();
        Storage::disk('local')->assertExists($path);

        $this->actingAs($user)->get("/profile/avatar/{$user->id}")->assertOk();
    });

    test('a photo from another school is not served', function (): void {
        Storage::fake('local');
        $user = schoolUser(UserRole::Teacher);
        $user->forceFill(['avatar' => 'avatars/x.jpg'])->save();
        Storage::disk('local')->put('avatars/x.jpg', 'x');
        $stranger = schoolUser(UserRole::Owner);

        $this->actingAs($stranger)->get("/profile/avatar/{$user->id}")->assertNotFound();
    });

    test('a non image upload is rejected', function (): void {
        $user = schoolUser(UserRole::Teacher);

        $this->actingAs($user)->put('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->create('evil.php', 10, 'text/x-php'),
        ])->assertSessionHasErrors('avatar');
    });
});

describe('password change', function (): void {
    test('a user changes the password with the current one', function (): void {
        $user = schoolUser(UserRole::Accountant);
        $user->forceFill(['password' => 'old-secret-1'])->save();

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'old-secret-1',
            'password' => 'new-secret-22',
            'password_confirmation' => 'new-secret-22',
        ])->assertRedirect('/profile')->assertSessionHasNoErrors();

        expect(Hash::check('new-secret-22', $user->refresh()->password))->toBeTrue();
    });

    test('a wrong current password is rejected', function (): void {
        $user = schoolUser(UserRole::Accountant);
        $user->forceFill(['password' => 'old-secret-1'])->save();

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'wrong',
            'password' => 'new-secret-22',
            'password_confirmation' => 'new-secret-22',
        ])->assertSessionHasErrors('current_password');

        expect(Hash::check('old-secret-1', $user->refresh()->password))->toBeTrue();
    });

    test('a short or unconfirmed password is rejected', function (): void {
        $user = schoolUser(UserRole::Accountant);
        $user->forceFill(['password' => 'old-secret-1'])->save();

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'old-secret-1',
            'password' => 'short',
            'password_confirmation' => 'other',
        ])->assertSessionHasErrors('password');
    });
});

describe('inactive accounts', function (): void {
    test('an inactive user cannot log in', function (): void {
        $user = schoolUser(UserRole::Teacher);
        $user->forceFill(['password' => 'secret-pass-1', 'is_active' => false])->save();

        $this->post('/login', ['login' => $user->email, 'password' => 'secret-pass-1'])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    });

    test('a signed in user who is turned off is logged out on the next request', function (): void {
        $user = schoolUser(UserRole::Teacher);
        $user->forceFill(['is_active' => false])->save();

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    });

    test('a successful login records the time', function (): void {
        $user = schoolUser(UserRole::Teacher);
        $user->forceFill(['password' => 'secret-pass-1'])->save();

        $this->post('/login', ['login' => $user->email, 'password' => 'secret-pass-1'])->assertRedirect();

        expect(User::find($user->id)->last_login_at)->not->toBeNull();
    });
});

it('does not let a user clear both email and mobile from their profile', function (): void {
    $school = School::factory()->create();
    $teacher = schoolUser(UserRole::Teacher, $school);

    $this->actingAs($teacher)->put(route('profile.update'), ['name' => 'Teacher', 'email' => '', 'mobile' => ''])
        ->assertSessionHasErrors(['email', 'mobile']);
});
