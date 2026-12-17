<?php

namespace App\Models;

use App\Enums\RuleField;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use Database\Factories\TriageRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property RuleField $match_field
 * @property TicketPriority $assign_priority
 * @property TicketCategory $assign_category
 */
#[Fillable([
    'name',
    'match_field',
    'match_pattern',
    'assign_priority',
    'assign_category',
    'auto_escalate',
    'is_active',
])]
class TriageRule extends Model
{
    /** @use HasFactory<TriageRuleFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'match_field' => RuleField::class,
            'assign_priority' => TicketPriority::class,
            'assign_category' => TicketCategory::class,
            'auto_escalate' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
