<?php

declare(strict_types=1);

return [
    'index' => [
        'status_partial' => 'Partially paid',
        'status_label' => 'Invoice status',
        'search_label' => 'Search student',
        'receipt_ready' => 'A receipt is ready for this payment.',
        'print_receipt' => 'Print receipt',
        'title' => 'Fee collection',
        'heading' => 'Fees and dues',
        'subheading' => 'View outstanding invoices and collect fees',
        'search_placeholder' => 'Search by name or ID...',
        'status_unpaid' => 'Unpaid',
        'status_paid' => 'Paid',
        'status_all' => 'All',
        'filter' => 'Filter',
        'empty_title' => 'No invoices found',
        'empty_description' => 'Change the filter and try again.',
        'col_student' => 'Student',
        'col_month' => 'Month',
        'col_total' => 'Total',
        'col_paid' => 'Paid',
        'col_due' => 'Due',
        'col_collect' => 'Collect',
        'amount' => 'Amount',
        'method' => 'Method',
        'collect' => 'Collect',
        'paid_badge' => 'Paid',
        'recent_receipts' => 'Recent receipts',
        'no_receipts' => 'No receipts yet.',
    ],
    'flash' => [
        'collected' => 'Fee collected successfully. Receipt no: :serial',
    ],
    'validation' => [
        'cancelled' => 'This invoice is cancelled and cannot be paid.',
        'minimum' => 'The minimum payment is 1 taka.',
        'positive' => 'Payment amount must be greater than zero.',
        'exceeds_due' => 'Payment amount exceeds remaining invoice due amount.',
        'duplicate_reference' => 'This payment reference was already used for another invoice.',
    ],
];
