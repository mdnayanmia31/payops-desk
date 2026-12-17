<?php

namespace App\Enums;

enum TicketCategory: string
{
    case WebhookFailure = 'webhook_failure';
    case MfsCheckout = 'mfs_checkout';
    case GatewayIpn = 'gateway_ipn';
    case QrSettlement = 'qr_settlement';
    case BillingStripe = 'billing_stripe';
    case ApiAuth = 'api_auth';
    case General = 'general';
}
