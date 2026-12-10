<?php

declare(strict_types=1);

return [
    'failed' => 'These credentials do not match any account.',
    'password' => 'The provided password is incorrect.',
    'inactive' => 'This account has been turned off. Please contact the school office.',
    'throttle' => 'Too many failed attempts. Please try again in :seconds seconds.',

    'login' => [
        'forgot_contact_school' => 'Forgot your password? Ask your school office to reset it.',
        'title' => 'Log in',
        'heading' => 'Log in',
        'subheading' => 'Log in to view your school\'s accounts and records',
        'identifier' => 'Mobile number or email',
        'identifier_placeholder' => '017xxxxxxxx or user@example.com',
        'password' => 'Password',
        'remember' => 'Remember me',
        'forgot' => 'Forgot your password?',
        'submit' => 'Log in',
        'demo_heading' => 'Demo login (one click)',
        'demo_owner' => 'Owner',
        'demo_teacher' => 'Teacher',
        'demo_accountant' => 'Accountant',
        'demo_parent' => 'Parent',
        'no_school' => 'Is your school not on KCAM yet?',
        'register_link' => 'Register a new school',
    ],

    'register' => [
        'title' => 'Register a new school',
        'heading' => 'Register your school',
        'subheading' => 'Digitise your school\'s accounts and records in just 3 minutes',
        'school_section' => '1. School details',
        'school_name' => 'School name (English)',
        'school_name_placeholder' => 'e.g. Green Valley Kindergarten',
        'school_name_bn' => 'School name (Bangla)',
        'school_name_bn_placeholder' => 'e.g. গ্রিন ভ্যালি কিন্ডারগার্টেন',
        'phone' => 'School official phone number',
        'address' => 'School address',
        'address_placeholder' => 'Road, area, upazila/district',
        'owner_section' => '2. Head teacher / owner details',
        'owner_name' => 'Your full name',
        'owner_name_placeholder' => 'Name of the owner or principal',
        'owner_email' => 'Email address',
        'owner_password' => 'Login password (at least 8 characters)',
        'owner_password_confirmation' => 'Confirm password',
        'submit' => 'Create school and get started',
        'have_account' => 'Already have an account?',
        'login_link' => 'Log in',
    ],

    'flash' => [
        'registered' => 'School registered successfully. Welcome to KCAM!',
    ],
    'processing' => 'Please wait...',
];
