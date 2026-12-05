<?php

declare(strict_types=1);

namespace App\Support\Enums;

/**
 * Types of official school certificates.
 */
enum CertificateType: string
{
    case Transfer = 'transfer';
    case Testimonial = 'testimonial';
    case Bonafide = 'bonafide';
    case Merit = 'merit';

    public function label(): string
    {
        return __('certificates.types.'.$this->value);
    }
}
