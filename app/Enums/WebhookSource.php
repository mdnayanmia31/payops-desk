<?php

namespace App\Enums;

enum WebhookSource: string
{
    case Bkash = 'bkash';
    case Nagad = 'nagad';
    case SslCommerz = 'sslcommerz';
    case BanglaQr = 'banglaqr';
    case Npsb = 'npsb';
    case Stripe = 'stripe';

    public function label(): string
    {
        return match ($this) {
            self::Bkash => 'bKash',
            self::Nagad => 'Nagad',
            self::SslCommerz => 'SSLCommerz',
            self::BanglaQr => 'BanglaQR',
            self::Npsb => 'NPSB / BEFTN',
            self::Stripe => 'Stripe',
        };
    }

    public function category(): TicketCategory
    {
        return match ($this) {
            self::Bkash, self::Nagad => TicketCategory::MfsCheckout,
            self::SslCommerz => TicketCategory::GatewayIpn,
            self::BanglaQr => TicketCategory::QrSettlement,
            self::Stripe => TicketCategory::BillingStripe,
            self::Npsb => TicketCategory::WebhookFailure,
        };
    }
}
