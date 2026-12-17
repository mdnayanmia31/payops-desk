<?php

namespace App\Enums;

enum RuleField: string
{
    case EventType = 'event_type';
    case Subject = 'subject';
    case Channel = 'channel';
    case Source = 'source';
}
