<?php

namespace App\Enums;

enum CourierProvider: string
{
    case Steadfast = 'steadfast';
    case Pathao = 'pathao';
    case Redx = 'redx';
    case Paperfly = 'paperfly';
    case Ecourer = 'ecourier';
    case Carrybee = 'carrybee';

    public function label(): string
    {
        return match ($this) {
            self::Steadfast => 'Steadfast Courier',
            self::Pathao => 'Pathao Courier',
            self::Redx => 'RedX',
            self::Paperfly => 'Paperfly',
            self::Ecourer => 'eCourier',
            self::Carrybee => 'Carrybee',
        };
    }
}
