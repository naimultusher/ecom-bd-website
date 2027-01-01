<?php

namespace App\Models;

use App\Enums\InquiryStatus;
use App\Enums\InquiryType;
use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $fillable = [
        'type',
        'name',
        'phone',
        'email',
        'company_name',
        'order_number',
        'subject',
        'message',
        'status',
        'admin_note',
        'is_read',
        'ip_address',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => InquiryType::class,
            'status' => InquiryStatus::class,
            'is_read' => 'boolean',
            'resolved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Inquiry $inquiry) {
            if ($inquiry->phone) {
                $inquiry->phone = PhoneNormalizer::normalize($inquiry->phone) ?? $inquiry->phone;
            }
        });
    }
}
