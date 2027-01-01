<?php

namespace App\Enums;

enum PageFooterGroup: string
{
    case AboutUs = 'about_us';
    case Policy = 'policy';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::AboutUs => 'About Us',
            self::Policy => 'Policy',
            self::None => 'None (Hidden from Footer)',
        };
    }
}
