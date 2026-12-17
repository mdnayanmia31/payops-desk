<?php

namespace App\Enums;

enum TicketChannel: string
{
    case Telegram = 'telegram';
    case Email = 'email';
    case ApiAlert = 'api_alert';
}
