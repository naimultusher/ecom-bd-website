<?php

namespace App\Enums;

enum InquiryType: string
{
    case Contact = 'contact';
    case Complaint = 'complaint';
    case Corporate = 'corporate';

    public function label(): string
    {
        return match ($this) {
            self::Contact => 'Contact Us',
            self::Complaint => 'Complaint / Advice',
            self::Corporate => 'Corporate',
        };
    }
}
