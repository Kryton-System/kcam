# Users, profiles and school settings

Every signed-in user has a profile page. The owner also manages the school's logins and the school's own details. This page follows the code in `ProfileController`, `UserController` and `SchoolSettingsController`.

## Screens and routes

All routes sit in the `auth` group of `routes/web.php`. None has a module switch.

| Method | URI | Name | Guard | Purpose |
|---|---|---|---|---|
| GET | `/profile` | `profile.edit` | Any signed-in user | Own profile |
| PUT | `/profile` | `profile.update` | Any signed-in user, `throttle:20,1` | Update name, email, mobile, photo |
| PUT | `/profile/password` | `profile.password` | Any signed-in user, `throttle:10,1` | Change own password |
| GET | `/profile/avatar/{account}` | `profile.avatar` | Any signed-in user of the same school | Stream a user's photo |
| GET | `/users` | `users.index` | `manage-users` | List school logins |
| GET | `/users/create` | `users.create` | `manage-users` | Add login form |
| POST | `/users` | `users.store` | `manage-users` | Create a login |
| GET | `/users/{account}/edit` | `users.edit` | `manage-users` | Edit login form |
| PUT | `/users/{account}` | `users.update` | `manage-users` | Save a login |
| POST | `/users/{account}/toggle` | `users.toggle` | `manage-users` | Enable or disable a login |
| PUT | `/users/{account}/password` | `users.password` | `manage-users`, `throttle:10,1` | Reset a login's password |
| GET | `/settings` | `settings.edit` | `manage-school` | School settings form |
| PUT | `/settings` | `settings.update` | `manage-school` | Save school settings |
| GET | `/settings/logo` | `settings.logo` | Any signed-in user of the school | Stream the school logo |

`{account}` is bound in `AppServiceProvider` to users of the signed-in user's school only. An id from another school returns 404.

Only the owner role holds `manage-users` and `manage-school`. Super admin also holds them through the seeder but has no school, so these pages do not work for it.

## Profile page

Shown to every role, including parents (the portal has a Profile button).

- Identity card: photo or initials (`x-avatar`), name, role badge (green when active), member since date, school name, last login and status.
- Role card: a short description of what the role can do, and shortcuts. `ProfileController::SHORTCUTS` lists the candidate links. A shortcut appears only when the user holds its permission and its module is switched on.
- Details form (`UpdateProfileRequest`): `name` required, `email` optional and unique, `mobile` optional, Bangladesh format, unique. Parents see a hint that the mobile number links them to their children. `avatar` is optional, JPG, PNG or WebP.
- Password form (`UpdatePasswordRequest`): needs the current password, and the new one follows `Password::defaults()`. The session is regenerated after the change.

A new photo is stored at `storage/app/private/avatars/<school_id>/`. The old file is deleted only after the new one is saved.

## User management (owner)

The Users page lists teacher, accountant and parent logins of the school, sorted by name, 20 per page.

- Role tabs with counts, and a search box over name, email and mobile.
- Each row shows photo, name, role, contact, last login and status.
- The owner's own row links to the profile page. Owner rows have no actions.

### Adding or editing a login

`SaveUserRequest` rules:

| Field | Rules |
|---|---|
| `name` | Required, max 255 |
| `role` | Required. One of `teacher`, `accountant`, `parent`. Owners are created only by `kcam:install`. |
| `email` | Required when there is no mobile. Valid, unique across the install. |
| `mobile` | Required for parents and when there is no email. `01[3-9]XXXXXXXX`, unique across the install. |
| `password` | Required on create, optional on edit. Confirmed, `Password::defaults()`. |

`role`, `school_id`, `password` and `is_active` are set with `forceFill()`. The `User` model's `saved` hook syncs the Spatie role when the role changes. The form defaults the role to teacher.

### Disabling and password reset

- Disable sets `users.is_active` to false. A confirmation prompt appears first. Enable sets it back.
- A disabled user cannot sign in (the login form shows `auth.inactive`), and the `EnsureUserIsActive` middleware in the web group signs out a disabled user on the next request.
- Reset password sets a new password for the login. The user is not notified.
- The owner cannot edit, disable or reset their own login or any owner login here. These requests return 403.

## School settings (owner)

`UpdateSchoolSettingsRequest` saves the school's `name` (required), `name_bn`, `eiin`, `phone`, `email`, `address`, `address_bn` and `logo`.

- The logo is JPG, PNG or WebP and is stored at `storage/app/private/schools/<school_id>/logo/`. The old logo is deleted after the new one is saved.
- The sidebar shows the logo for every user of the school, through `settings.logo`. Without a logo it shows the first letter of the school name.

## Database

Migration `2026_12_03_173758_add_profile_fields_to_users_table` adds to `users`:

| Column | Type | Notes |
|---|---|---|
| `avatar` | string, nullable | Path on the private `local` disk |
| `is_active` | boolean, default true | Owner-controlled switch |
| `last_login_at` | timestamp, nullable | Set on each successful login |

The `schools.logo` column already existed. `manage-users` was added to `RoleAndPermissionSeeder`. Run the seeder on an existing install to grant it to the owner role.

## Layout changes

- Sidebar: Users and Settings links for the owner, the school logo, and the user's photo in the footer linking to the profile.
- Mobile header: the user's photo links to the profile.
- Owner dashboard quick actions: Add user login and School settings.

## Testing

`tests/Feature/ProfileTest.php`, `tests/Feature/UserManagementTest.php` and `tests/Feature/SchoolSettingsTest.php`.

```bash
php artisan test --compact tests/Feature/ProfileTest.php tests/Feature/UserManagementTest.php tests/Feature/SchoolSettingsTest.php
```

## Limitations

- The owner cannot be changed from the app, and a second owner cannot be added.
- Staff records are still not linked to login accounts (`Staff.user_id` is never written).
- Password resets and enable or disable changes are not written to the activity log.
- No email or SMS is sent when a login is created or its password is reset. Share the password with the user directly.
- Module switches and the school timezone are not editable on the settings page.
