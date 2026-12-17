<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Open = 'open';
    case Investigating = 'investigating';
    case WaitingCustomer = 'waiting_customer';
    case Escalated = 'escalated';
    case Resolved = 'resolved';
}
