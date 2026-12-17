<?php

namespace App\Enums;

enum PlanTier: string
{
    case Starter = 'starter';
    case Growth = 'growth';
    case Enterprise = 'enterprise';
}
