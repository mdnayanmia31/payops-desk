<?php

namespace App\Enums;

enum EscalationTarget: string
{
    case Linear = 'linear';
    case Slack = 'slack';
    case Telegram = 'telegram';
}
