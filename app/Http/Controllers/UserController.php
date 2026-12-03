<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ResetUserPasswordRequest;
use App\Http\Requests\SaveUserRequest;
use App\Models\User;
use App\Support\Enums\UserRole;
use App\Support\Helpers\Search;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Owner-only management of the school's logins. {account} is bound to the owner's school only.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $schoolId = $request->user()->school_id;
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 100);
        $role = UserRole::tryFrom((string) $request->query('role', ''));

        $query = User::query()
            ->where('school_id', $schoolId)
            ->whereIn('role', array_map(fn (UserRole $r): string => $r->value, UserRole::schoolRoles()))
            ->orderBy('name');

        if ($role !== null) {
            $query->where('role', $role->value);
        }

        if ($search !== '') {
            Search::contains($query, ['name', 'email', 'mobile'], $search);
        }

        return view('users.index', [
            'users' => $query->paginate(20)->withQueryString(),
            'search' => $search,
            'role' => $role,
            'counts' => User::query()->where('school_id', $schoolId)
                ->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role'),
        ]);
    }

    public function create(): View
    {
        return view('users.form', ['account' => new User(['name' => ''])]);
    }

    public function store(SaveUserRequest $request): RedirectResponse
    {
        $account = new User($request->accountData());
        $account->forceFill([
            'school_id' => $request->user()->school_id,
            'role' => $request->role(),
            'password' => $request->newPassword(),
            'is_active' => true,
        ])->save();

        return redirect()->route('users.index')->with('success', __('users.flash.added'));
    }

    public function edit(Request $request, User $account): View
    {
        $this->ensureNotSelfOrOwner($request, $account);

        return view('users.form', ['account' => $account]);
    }

    public function update(SaveUserRequest $request, User $account): RedirectResponse
    {
        $this->ensureNotSelfOrOwner($request, $account);

        $account->fill($request->accountData())->forceFill(['role' => $request->role()]);

        if ($request->newPassword() !== null) {
            $account->forceFill(['password' => $request->newPassword()]);
        }

        $account->save();

        return redirect()->route('users.index')->with('success', __('users.flash.updated'));
    }

    public function toggle(Request $request, User $account): RedirectResponse
    {
        $this->ensureNotSelfOrOwner($request, $account);

        $account->forceFill(['is_active' => ! $account->is_active])->save();

        return back()->with('success', $account->is_active ? __('users.flash.enabled') : __('users.flash.disabled'));
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $account): RedirectResponse
    {
        $this->ensureNotSelfOrOwner($request, $account);

        $account->forceFill(['password' => $request->validated('password')])->save();

        return back()->with('success', __('users.flash.password_reset'));
    }

    /**
     * The owner manages their own login from the profile page, and owner accounts are not editable here.
     */
    private function ensureNotSelfOrOwner(Request $request, User $account): void
    {
        abort_if($account->is($request->user()) || $account->role === UserRole::Owner, 403);
    }
}
