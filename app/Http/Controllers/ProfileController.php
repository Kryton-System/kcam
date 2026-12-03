<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    /**
     * Shortcuts offered on the profile page: [route, permission, module, lang key].
     *
     * @var list<array{0: string, 1: string, 2: ?string, 3: string}>
     */
    private const SHORTCUTS = [
        ['portal.index', 'view-portal', 'portal', 'portal'],
        ['attendance.index', 'take-attendance', 'attendance', 'attendance'],
        ['students.index', 'view-students', 'students', 'students'],
        ['exams.index', 'enter-marks', 'exams', 'marks'],
        ['fees.index', 'collect-fees', 'fees', 'fees'],
        ['accounts.index', 'view-accounts', 'accounts', 'accounts'],
        ['notices.index', 'view-notices', 'notices', 'notices'],
        ['users.index', 'manage-users', null, 'users'],
        ['settings.edit', 'manage-school', null, 'settings'],
    ];

    public function edit(Request $request): View
    {
        $user = $request->user();
        $user->loadMissing('school');

        return view('profile.edit', [
            'user' => $user,
            'shortcuts' => $this->shortcutsFor($user),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $oldAvatar = $user->avatar;
        $newAvatar = $request->file('avatar')?->store("avatars/{$user->school_id}", 'local');

        $user->fill($request->profileData());

        if ($newAvatar !== null) {
            $user->forceFill(['avatar' => $newAvatar]);
        }

        $user->save();

        // The old photo goes only after the new one is saved, so a failed save never loses it.
        if ($newAvatar !== null && $oldAvatar !== null) {
            Storage::disk('local')->delete($oldAvatar);
        }

        return redirect()->route('profile.edit')->with('success', __('profile.flash.updated'));
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->forceFill(['password' => $request->validated('password')])->save();
        $request->session()->regenerate();

        return redirect()->route('profile.edit')->with('success', __('profile.flash.password'));
    }

    /**
     * Profile photo, served through the app so only users of the same school can fetch it.
     */
    public function avatar(User $account): StreamedResponse
    {
        abort_if($account->avatar === null || ! Storage::disk('local')->exists($account->avatar), 404);

        return Storage::disk('local')->response($account->avatar);
    }

    /**
     * @return list<array{route: string, label: string}>
     */
    private function shortcutsFor(User $user): array
    {
        $shortcuts = [];

        foreach (self::SHORTCUTS as [$route, $permission, $module, $key]) {
            if (($module === null || config("kcam.modules.{$module}")) && $user->can($permission)) {
                $shortcuts[] = ['route' => $route, 'label' => __("profile.shortcuts.{$key}")];
            }
        }

        return $shortcuts;
    }
}
