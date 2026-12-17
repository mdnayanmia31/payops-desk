<?php

namespace Database\Factories;

use App\Enums\RuleField;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Models\TriageRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TriageRule> */
class TriageRuleFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'bKash execution timeout',
            'match_field' => RuleField::EventType,
            'match_pattern' => 'bkash.payment.execution_timeout',
            'assign_priority' => TicketPriority::Urgent,
            'assign_category' => TicketCategory::MfsCheckout,
            'auto_escalate' => false,
            'is_active' => true,
        ];
    }
}
