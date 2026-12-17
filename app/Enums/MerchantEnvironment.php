<?php

namespace App\Enums;

enum MerchantEnvironment: string
{
    case Live = 'live';
    case Sandbox = 'sandbox';
}
