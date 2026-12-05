<?php

declare(strict_types=1);

return [
    'title' => 'Features',
    'nav' => 'Features',
    'badge' => 'Everything in one app',
    'heading' => 'Every feature your kindergarten needs, in Bangla and English',
    'subheading' => 'Admission to result card, fee collection to cash book, attendance to the parent portal. Built for Bangladeshi schools and made to work on a phone.',
    'jump' => 'Jump to',
    'cta_heading' => 'See it with real looking data',
    'cta_body' => 'Sign in to the demo school with 256 students and a full year of fees, attendance and results.',
    'cta_login' => 'Open the demo',
    'cta_home' => 'Back to home',
    'screenshot_of' => 'Screenshot of :area',
    'shot_dashboard' => 'Owner dashboard',
    'shot_mobile' => 'Parent portal on a phone',
    'shot_note' => 'Screenshots from the demo school. All names and numbers are fictional.',
    'receipt_heading' => 'A real money receipt',
    'receipt_body' => 'Office and guardian copies on one A4 page, with the amount in words.',
    'soon' => 'Coming soon',
    'roles_heading' => 'Who uses what',
    'roles' => [
        ['Owner', 'Everything: students, fees, accounts, payroll, staff, user logins and school settings.'],
        ['Teacher', 'Attendance, marks entry, student list and notices for their classes.'],
        ['Accountant', 'Fee collection, receipts, expenses, cash book and inventory.'],
        ['Parent', 'Own children only: attendance, published results, fees, receipts and notices.'],
    ],
    'groups' => [
        'students' => [
            'title' => 'Students and admission',
            'body' => 'A complete record for every child, from the first day to the transfer certificate.',
            'items' => [
                'Admission with BDRIS birth registration number',
                'Student photo and guardian NID scans, stored privately',
                'Class, section and roll for every academic year',
                'Search and filter by name, code, class and section',
                'Student profile with guardians, fees and results',
            ],
        ],
        'attendance' => [
            'title' => 'Daily attendance',
            'body' => 'Teachers mark a whole section in under a minute, even with a weak connection.',
            'items' => [
                'Present, absent, late and excused',
                'Mark the whole section with one tap, then change the few who are absent',
                'Works offline and syncs when the network returns',
                'Today\'s attendance on every dashboard',
            ],
        ],
        'fees' => [
            'title' => 'Fees and receipts',
            'body' => 'Collect fees at the counter or by mobile banking and give a proper receipt every time.',
            'items' => [
                'Fee heads: monthly tuition, session, exam, admission',
                'Fee structure per class and academic year',
                'Discounts and part payments, with the balance tracked',
                'Cash, bKash, Nagad, Rocket, card and bank transfer',
                'Numbered money receipt with office and guardian copies and amount in words',
                'Duplicate payment protection',
            ],
        ],
        'exams' => [
            'title' => 'Exams, results and transcripts',
            'body' => 'From marks entry to a printed transcript, with GPA calculated for you.',
            'items' => [
                'Create exams for the academic year',
                'Marks entry by class and subject, with pass marks',
                'Automatic grade and GPA on the national 5.0 scale',
                'Tabulation sheet with class position, printable',
                'Publish results to lock marks and show them to parents',
                'Official academic transcript for each student',
            ],
        ],
        'certificates' => [
            'title' => 'Certificates',
            'body' => 'Issue official certificates with a serial number in seconds.',
            'items' => [
                'Testimonial, transfer, bonafide and merit certificates',
                'Gapless serial numbers per year',
                'School letterhead, logo and seal space',
                'Print or save as PDF with Bangla intact',
            ],
        ],
        'portal' => [
            'title' => 'Parent portal',
            'body' => 'Parents sign in with their mobile number and see only their own children.',
            'items' => [
                'Switch between siblings',
                'Attendance summary for the month',
                'Published results and transcript download',
                'Invoices, payments and receipts',
                'Notices meant for parents and their child\'s class',
            ],
        ],
        'accounts' => [
            'title' => 'Accounts',
            'body' => 'Know where the money comes from and where it goes.',
            'items' => [
                'Expenses by category, voided with a reason, never deleted',
                'Monthly income and expense summary',
                'Daily cash book, printable',
                'Fee income counted from completed payments',
            ],
        ],
        'staff' => [
            'title' => 'Staff and payroll',
            'body' => 'Keep staff records and pay salaries on time.',
            'items' => [
                'Staff records with designation and joining date',
                'Generate payslips for the month in one click',
                'Deductions and advances',
                'Mark payslips as paid',
            ],
        ],
        'transport' => [
            'title' => 'Transport',
            'body' => 'Plan van routes and know who rides where.',
            'items' => [
                'Vehicles with driver name, mobile and capacity',
                'Routes with stops',
                'Assign students with a capacity check',
                'Printable route list for the driver',
            ],
        ],
        'inventory' => [
            'title' => 'Inventory',
            'body' => 'Stop running out of chalk, paper and supplies.',
            'items' => [
                'Items with unit and low stock level',
                'Stock in, stock out and adjustments with a reason',
                'Low stock count on the owner dashboard',
            ],
        ],
        'notices' => [
            'title' => 'Notices',
            'body' => 'Tell everyone, or just one class, in Bangla and English.',
            'items' => [
                'Audience: everyone, parents, teachers or one class',
                'Bangla and English text side by side',
                'Shown in the app and the parent portal',
                'SMS sending',
            ],
            'soon' => [3],
        ],
        'dashboards' => [
            'title' => 'Dashboards',
            'body' => 'Each role opens the app to the numbers its job needs.',
            'items' => [
                'Owner: students, collection, dues, attendance, payroll and stock',
                'Teacher: today\'s attendance and quick links to marks',
                'Accountant: today\'s and this month\'s collection',
                'Every figure counted live from real records',
            ],
        ],
        'admin' => [
            'title' => 'Users, roles and settings',
            'body' => 'The owner controls who can sign in and what they can do.',
            'items' => [
                'Add teacher, accountant and parent logins',
                'Disable a login or reset its password',
                'Profile page with photo and password change for every user',
                'School name, Bangla name, EIIN, address and logo',
                'Role based permissions on every page',
            ],
        ],
        'platform' => [
            'title' => 'Bangla, mobile and security',
            'body' => 'Made for how Bangladeshi schools actually work.',
            'items' => [
                'Full Bangla and English, switch any time',
                'Bangla digits, taka sign and local mobile numbers',
                'Installable on the phone like an app',
                'Each school\'s data kept apart, private uploads',
                'Login rate limiting and secure headers',
                'Modules switched on or off per package',
            ],
        ],
    ],
];
