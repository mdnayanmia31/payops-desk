<?php

namespace App\Enums;

enum AiReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Edited = 'edited';
    case Rejected = 'rejected';
}
