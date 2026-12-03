<?php

declare(strict_types=1);

return [
    'title' => 'My profile',
    'subheading' => 'Your account details, photo and password',
    'member_since' => 'Member since :date',
    'last_login' => 'Last login',
    'never' => 'Not yet',
    'school' => 'School',
    'status' => 'Account status',
    'active' => 'Active',
    'inactive' => 'Turned off',
    'role_heading' => 'Your role',
    'roles' => [
        'owner' => 'Runs the whole school: students, fees, exams, staff, payroll, accounts and settings. Adds logins for teachers, accountants and parents.',
        'teacher' => 'Takes daily attendance, enters exam marks, views the student list and sends notices.',
        'accountant' => 'Collects fees, prints receipts, records expenses and keeps the cash book.',
        'parent' => 'Sees your children\'s attendance, results, fees and school notices.',
        'super_admin' => 'Platform administrator.',
    ],
    'shortcuts_heading' => 'Quick links',
    'shortcuts' => [
        'portal' => 'My children',
        'attendance' => 'Take attendance',
        'students' => 'Student list',
        'marks' => 'Enter marks',
        'fees' => 'Collect fees',
        'accounts' => 'Accounts',
        'notices' => 'Notices',
        'users' => 'Manage users',
        'settings' => 'School settings',
    ],
    'details' => [
        'heading' => 'Personal details',
        'subheading' => 'You can log in with your email or mobile number.',
        'name' => 'Full name',
        'email' => 'Email',
        'mobile' => 'Mobile',
        'parent_mobile_hint' => 'Your children are linked to this mobile number. Ask the school office before changing it.',
        'avatar' => 'Profile photo',
        'avatar_hint' => 'JPG, PNG or WebP, up to 2 MB.',
        'save' => 'Save changes',
    ],
    'password' => [
        'heading' => 'Change password',
        'subheading' => 'Use at least 8 characters.',
        'current' => 'Current password',
        'new' => 'New password',
        'confirm' => 'Confirm new password',
        'save' => 'Update password',
    ],
    'flash' => [
        'updated' => 'Profile saved.',
        'password' => 'Password changed.',
    ],
];
