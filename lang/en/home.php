<?php

declare(strict_types=1);

return [
    'title' => 'School Management Platform for Kindergartens & Primary Schools',
    'nav' => [
        'label' => 'Main navigation',
        'comparison' => 'Why KCAM',
        'modules' => 'Inside the App',
        'onboarding' => 'How It Starts',
        'faq' => 'FAQ',
        'login' => 'Sign in',
        'register' => 'Register school',
        'dashboard' => 'Dashboard',
    ],
    'hero' => [
        'badge' => 'Built for kindergartens and primary schools of every size',
        'heading' => 'Stop losing fees to paper registers and manual receipt books.',
        'subheading' => 'Give your school owner, teachers, accountant, and parents one bilingual system on any phone. Take attendance in two taps, issue numbered receipts, and close your daily cash book in minutes.',
        'cta_primary' => 'Sign in to School',
        'cta_dashboard' => 'Go to Dashboard',
        'cta_register' => 'Register Your School',
        'cta_secondary' => 'Explore Modules',
        'trust_1' => 'English & Bangla on every screen',
        'trust_2' => 'Gapless numbered receipts',
        'trust_3' => 'Ready in under 1 hour',
        'image_alt' => 'KCAM digital school building, mobile attendance app, and numbered receipt preview',
        'image_caption' => 'Built for principals, teachers, accountants, and parents on any phone.',
    ],
    'preview' => [
        'title' => 'See what each role gets',
        'sample_badge' => 'Sample school data',
        'tabs' => [
            'owner' => 'Owner',
            'teacher' => 'Teacher',
            'accountant' => 'Accountant',
        ],
        'owner' => [
            'kpis' => [
                ['label' => 'Collected this month', 'value' => 'BDT 1,42,500', 'tone' => 'emerald'],
                ['label' => 'Outstanding dues', 'value' => 'BDT 18,400', 'tone' => 'amber'],
                ['label' => 'Net surplus', 'value' => 'BDT 86,500', 'tone' => 'slate'],
            ],
            'list_title' => 'Latest numbered receipts',
            'rows' => [
                ['primary' => 'Ayan Rahman (Class KG)', 'meta' => 'REC-2026-0418 | Cash', 'amount' => 'BDT 1,800'],
                ['primary' => 'Nusrat Jahan (Class 2)', 'meta' => 'REC-2026-0417 | bKash', 'amount' => 'BDT 2,200'],
                ['primary' => 'Tahmid Hasan (Nursery)', 'meta' => 'REC-2026-0416 | Cash', 'amount' => 'BDT 1,500'],
            ],
        ],
        'teacher' => [
            'kpis' => [
                ['label' => 'Active students', 'value' => '184', 'tone' => 'slate'],
                ['label' => 'Present today', 'value' => '174 (94.5%)', 'tone' => 'emerald'],
                ['label' => 'Pending class', 'value' => 'Class 2', 'tone' => 'amber'],
            ],
            'list_title' => 'Today\'s class attendance',
            'rows' => [
                ['primary' => 'Play & Nursery', 'meta' => '52 / 52 marked', 'amount' => 'Done'],
                ['primary' => 'Class 1 (Section A & B)', 'meta' => '48 / 48 marked', 'amount' => 'Done'],
                ['primary' => 'Class 2 (Section A)', 'meta' => '28 / 38 marked', 'amount' => 'Pending'],
            ],
            'privacy_note' => 'Teachers never see school fee totals, cash books, or staff salaries.',
        ],
        'accountant' => [
            'kpis' => [
                ['label' => 'Collected today', 'value' => 'BDT 14,200', 'tone' => 'emerald'],
                ['label' => 'Payments today', 'value' => '9 receipts', 'tone' => 'slate'],
                ['label' => 'Daily cash closing', 'value' => 'BDT 11,450', 'tone' => 'emerald'],
            ],
            'list_title' => 'Today\'s expense ledger',
            'rows' => [
                ['primary' => 'Stationery & Exam Paper', 'meta' => 'Dhaka Book House', 'amount' => 'BDT 1,850'],
                ['primary' => 'Van Fuel & Maintenance', 'meta' => 'Route 01 (Uttara)', 'amount' => 'BDT 900'],
                ['primary' => 'Electricity Bill', 'meta' => 'DESCO Prepaid', 'amount' => 'BDT 3,200'],
            ],
        ],
    ],
    'comparison' => [
        'heading' => 'Why schools move from notebooks to KCAM',
        'subheading' => 'Paper registers cost your school money every month through forgotten dues, manual math errors, and hours of duplicate work.',
        'col_paper' => 'Paper & spreadsheets today',
        'col_kcam' => 'With KCAM',
        'rows' => [
            [
                'area' => 'Fee collection & dues',
                'paper' => 'Handwritten receipt books, forgotten dues, and awkward disputes with parents at month end.',
                'kcam' => 'One-tap monthly invoices, sibling or merit discounts, and gapless numbered receipts (REC-YYYY-NNNNN).',
            ],
            [
                'area' => 'Daily attendance',
                'paper' => 'Paper registers sit in the office; the principal finds out who is absent days later.',
                'kcam' => 'Teachers mark attendance on their phone in under 2 minutes; totals appear live on your board.',
            ],
            [
                'area' => 'Accounts & payroll',
                'paper' => 'Fee income in one notebook, expenses in another, and teacher advances settled by memory.',
                'kcam' => 'Daily cash book, void-with-reason expense log, and one-click monthly staff payslips.',
            ],
            [
                'area' => 'Parent communication',
                'paper' => 'Printed slips get lost in school bags and parents keep calling the office for fee balances.',
                'kcam' => 'Read-only parent portal showing attendance, dues, receipts, published marks, and school notices.',
            ],
        ],
    ],
    'modules' => [
        'heading' => 'Every core school workflow, structured cleanly',
        'subheading' => 'Turn modules on or off per school so staff only see the tools they actually use.',
        'academic_title' => 'Academic & Parent Engagement',
        'finance_title' => 'Finance & School Operations',
        'academic' => [
            [
                'name' => 'Student Admissions & Profiles',
                'desc' => 'Store student photos, 17-digit birth registration numbers, religion, blood group, and guardian NID scans privately.',
            ],
            [
                'name' => '2-Tap Daily Attendance',
                'desc' => 'Mark present, absent, late, or excused per class and section with instant percentage tracking.',
            ],
            [
                'name' => 'Exams & GPA Marks',
                'desc' => 'Enter subject marks with automatic Bangladesh primary grading and lock results once published.',
            ],
            [
                'name' => 'Notices & Parent Portal',
                'desc' => 'Send whole-school or class-specific notices and give parents read-only access to their children.',
            ],
        ],
        'finance' => [
            [
                'name' => 'Monthly Fees & Receipts',
                'desc' => 'Generate monthly bills, apply fixed or percentage waivers, and issue tamper-resistant numbered receipts.',
            ],
            [
                'name' => 'Accounts & Daily Cash Book',
                'desc' => 'Track categorized expenses, void mistakes with an audit reason, and verify daily closing cash.',
            ],
            [
                'name' => 'Staff Directory & Payroll',
                'desc' => 'Manage teacher profiles, generate monthly payslips, record advances/deductions, and print pay slips.',
            ],
            [
                'name' => 'Inventory & School Transport',
                'desc' => 'Prevent negative book/uniform stock with ledger checks and enforce van seat capacity across routes.',
            ],
        ],
    ],
    'trust' => [
        'heading' => 'Engineered to protect your school\'s money and student data',
        'subheading' => 'Small schools deserve the same financial and security controls as large institutions.',
        'items' => [
            [
                'title' => 'Zero rounding drift',
                'desc' => 'All fees, discounts, expenses, and salaries are stored and calculated in integer poisha, never floating-point decimals.',
            ],
            [
                'title' => 'Double-click safe payments',
                'desc' => 'Row-level database locks and unique request IDs prevent duplicate receipts even on unstable mobile internet.',
            ],
            [
                'title' => 'Full accountability log',
                'desc' => 'Every fee collected, expense voided, and notice published records who did it and when.',
            ],
            [
                'title' => 'Isolated student documents',
                'desc' => 'Student photos and guardian NID scans stay off public web folders and stream only to authorized school staff.',
            ],
        ],
    ],
    'onboarding' => [
        'heading' => 'Live in your school in 3 straightforward steps',
        'steps' => [
            [
                'num' => '1',
                'title' => 'Set up your school profile',
                'desc' => 'Your academic year, Play-to-Class 5 structure, sections, and fee heads are created automatically.',
            ],
            [
                'num' => '2',
                'title' => 'Add students & staff',
                'desc' => 'Enter your first class in minutes with student names, guardian mobiles, and optional NID documents.',
            ],
            [
                'num' => '3',
                'title' => 'Collect fees & mark attendance',
                'desc' => 'Teachers mark roll call on phones while the office issues numbered receipts and closes the daily cash book.',
            ],
        ],
    ],
    'faq' => [
        'heading' => 'Questions school owners ask before switching',
        'items' => [
            [
                'q' => 'Can teachers with basic Android phones use it comfortably?',
                'a' => 'Yes. Screens are built mobile-first with large touch targets and clear English or Bangla labels, so teachers can finish class attendance in under two minutes.',
            ],
            [
                'q' => 'What happens if the internet drops while collecting a fee?',
                'a' => 'Each fee collection sends a unique request identifier and locks the invoice row, preventing accidental double payments if someone taps twice on a slow connection.',
            ],
            [
                'q' => 'Will teachers see our school\'s income, dues, or salaries?',
                'a' => 'No. KCAM enforces strict role-based dashboards and route permissions. Teachers only see attendance, exams, students, and notices.',
            ],
            [
                'q' => 'Can we run KCAM on our own dedicated school server?',
                'a' => 'Yes. KCAM supports both single-school dedicated installs (configured with one install command) and hosted deployments, with modules toggled to match your school\'s needs.',
            ],
        ],
    ],
    'cta' => [
        'heading' => 'Ready to run a calmer, leak-free school?',
        'subheading' => 'Sign in to your school workspace or register your school to get started.',
        'button_login' => 'Sign in to Portal',
        'button_register' => 'Register Your School',
    ],
    'footer' => [
        'description' => 'Bangla-and-English school operations software for small kindergartens and primary schools. Built for clarity with attendance, fees, exams, accounts, and parent updates.',
        'col_platform' => 'Platform',
        'col_access' => 'School Access',
        'col_standards' => 'Built-In Standards',
        'standards' => [
            'Fail-closed school data isolation',
            'Integer-poisha fee & payroll math',
            'Gapless numbered receipt serials',
            'Mobile-first bilingual interface',
        ],
        'rights' => 'All rights reserved.',
        'status' => 'System Status',
        'back_to_top' => 'Back to top',
    ],
    'screens' => [
        'heading' => 'See the real app',
        'subheading' => 'Screenshots from the demo school with 256 students. All names and numbers are fictional.',
        'all' => 'See all features',
    ],
];
