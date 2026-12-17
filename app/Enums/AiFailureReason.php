<?php

namespace App\Enums;

enum AiFailureReason: string
{
    case Hallucination = 'hallucination';
    case WrongTone = 'wrong_tone';
    case StaleDocs = 'stale_docs';
    case MissedEdgeCase = 'missed_edge_case';
    case None = 'none';
}
