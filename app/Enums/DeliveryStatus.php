<?php

namespace App\Enums;

enum DeliveryStatus: string
{
    case LoggedDryRun = 'logged_dry_run';
    case Sent = 'sent';
    case Failed = 'failed';
}
