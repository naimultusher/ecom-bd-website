<?php

namespace App\Enums;

enum SmsProvider: string
{
    case SslWireless = 'ssl_wireless';
    case BulkSmsBd = 'bulksmsbd';
    case MimSms = 'mimsms';
    case AlphaSms = 'alpha_sms';
    case GreenWeb = 'greenweb';

    public function label(): string
    {
        return match ($this) {
            self::SslWireless => 'SSL Wireless',
            self::BulkSmsBd => 'BulkSMSBD',
            self::MimSms => 'MimSMS',
            self::AlphaSms => 'Alpha SMS',
            self::GreenWeb => 'GreenWeb',
        };
    }
}
