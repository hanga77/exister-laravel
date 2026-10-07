<?php

namespace App\Enums;

enum DonationChannel: string
{
    case MobileMoney = 'mobile_money';
    case Paypal = 'paypal';
    case Card = 'card';

    public function label(): string
    {
        return match ($this) {
            self::MobileMoney => 'Mobile Money',
            self::Paypal => 'PayPal',
            self::Card => 'Carte bancaire',
        };
    }
}
