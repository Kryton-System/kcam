<?php

declare(strict_types=1);

return [
    'title' => 'Certificates',
    'heading' => 'Student Certificates',
    'subheading' => 'Issue and export Transfer, Testimonial, Bonafide, and Merit certificates',

    'types' => [
        'transfer' => 'Transfer Certificate (TC)',
        'testimonial' => 'Testimonial / Character Certificate',
        'bonafide' => 'Studentship / Bonafide Certificate',
        'merit' => 'Merit / Completion Certificate',
    ],

    'form' => [
        'conduct_default' => 'Good',
        'title' => 'Issue New Certificate',
        'student' => 'Student',
        'select_student' => 'Select student',
        'type' => 'Certificate type',
        'issued_on' => 'Issue date',
        'leaving_date' => 'Leaving date (required for TC)',
        'conduct' => 'Conduct & character',
        'conduct_placeholder' => 'e.g. Good / Excellent',
        'remarks' => 'Remarks (optional)',
        'submit' => 'Issue Certificate',
    ],

    'filters' => [
        'search' => 'Search by serial, name, or ID',
        'all_types' => 'All types',
        'filter' => 'Filter',
        'reset' => 'Reset',
    ],

    'list' => [
        'col_serial' => 'Serial No.',
        'col_student' => 'Student',
        'col_type' => 'Type',
        'col_issued' => 'Issued On',
        'col_actions' => 'Actions',
        'view' => 'View / Print',
        'pdf' => 'PDF',
        'empty_title' => 'No certificates issued yet',
        'empty_description' => 'Use the form above to issue a numbered certificate for a student.',
    ],

    'show' => [
        'back' => 'Back to certificates',
        'print' => 'Print',
        'export_pdf' => 'Export PDF',
        'serial' => 'Serial No.',
        'issued_on' => 'Date of Issue',
        'academic_year' => 'Academic Year',
        'student_id' => 'Student ID',
        'guardian' => 'Son / Daughter of',
        'class' => 'Class',
        'roll' => 'Roll No.',
        'dob' => 'Date of Birth',
        'leaving_date' => 'Date of Leaving',
        'conduct' => 'Conduct & Character',
        'remarks' => 'Remarks',
        'prepared_by' => 'Prepared By',
        'principal' => 'Principal / Head Teacher',
        'eiin' => 'EIIN',
        'bodies' => [
            'transfer' => 'This is to certify that :name (Student ID: :code), child of :guardian, was a bona fide student of :class (Roll: :roll) during academic year :year. Having cleared all school dues, the student is granted this Transfer Certificate as of :leaving.',
            'testimonial' => 'This is to certify that :name (Student ID: :code), child of :guardian, studied in :class (Roll: :roll) during academic year :year. To the best of our knowledge, the student bears a good moral character, with conduct rated :conduct, and showed sincere interest in school activities.',
            'bonafide' => 'This is to certify that :name (Student ID: :code), child of :guardian, is a regular bona fide student of this institution currently enrolled in :class (Roll: :roll) for academic year :year.',
            'merit' => 'This certificate is proudly awarded to :name (Student ID: :code) of :class (Roll: :roll) in recognition of commendable academic performance and exemplary conduct during academic year :year.',
        ],
    ],

    'flash' => [
        'issued' => 'Certificate :serial issued.',
    ],

    'student_page' => [
        'back' => 'Back to student',
        'subheading' => 'Certificates issued to this student',
        'issue_title' => 'Issue a certificate for this student',
        'list_title' => 'Issued certificates',
        'class_none' => 'No class',
    ],
];
