<?php

declare(strict_types=1);

return [
    'index' => [
        'status_partial' => 'আংশিক পরিশোধিত',
        'status_label' => 'ইনভয়েসের অবস্থা',
        'search_label' => 'শিক্ষার্থী খুঁজুন',
        'receipt_ready' => 'এই পরিশোধের রসিদ তৈরি হয়েছে।',
        'print_receipt' => 'রসিদ প্রিন্ট করুন',
        'title' => 'ফি আদায়',
        'heading' => 'ফি ও বকেয়া',
        'subheading' => 'বকেয়া চালান দেখুন ও ফি আদায় করুন',
        'search_placeholder' => 'নাম অথবা আইডি দিয়ে খুঁজুন...',
        'status_unpaid' => 'বকেয়া',
        'status_paid' => 'পরিশোধিত',
        'status_all' => 'সব',
        'filter' => 'ফিল্টার করুন',
        'empty_title' => 'কোনো চালান পাওয়া যায়নি',
        'empty_description' => 'ফিল্টার বদলে আবার চেষ্টা করুন।',
        'col_student' => 'শিক্ষার্থী',
        'col_month' => 'মাস',
        'col_total' => 'মোট',
        'col_paid' => 'পরিশোধিত',
        'col_due' => 'বকেয়া',
        'col_collect' => 'আদায়',
        'amount' => 'পরিমাণ',
        'method' => 'মাধ্যম',
        'collect' => 'আদায়',
        'paid_badge' => 'পরিশোধিত',
        'recent_receipts' => 'সাম্প্রতিক রসিদ',
        'no_receipts' => 'এখনও কোনো রসিদ নেই।',
    ],
    'flash' => [
        'collected' => 'ফি আদায় সম্পন্ন হয়েছে। রসিদ নং: :serial',
    ],
    'validation' => [
        'cancelled' => 'এই বিলটি বাতিল, পরিশোধ করা যাবে না।',
        'minimum' => 'সর্বনিম্ন পরিশোধ ১ টাকা।',
        'positive' => 'পরিশোধের পরিমাণ শূন্যের বেশি হতে হবে।',
        'exceeds_due' => 'পরিশোধের পরিমাণ বকেয়ার চেয়ে বেশি।',
        'duplicate_reference' => 'এই পরিশোধের রেফারেন্স অন্য একটি বিলে ব্যবহার হয়েছে।',
    ],
];
