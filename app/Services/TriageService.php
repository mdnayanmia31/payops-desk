<?php

namespace App\Services;

use App\Enums\RuleField;
use App\Enums\TicketChannel;
use App\Models\TriageRule;
use App\Models\WebhookEvent;
use Illuminate\Support\Str;

class TriageService
{
    public function match(string $subject, TicketChannel $channel, ?WebhookEvent $event): ?TriageRule
    {
        $rules = TriageRule::where('is_active', true)->orderBy('id')->get();

        return $rules->first(function (TriageRule $rule) use ($subject, $channel, $event) {
            $value = match ($rule->match_field) {
                RuleField::EventType => $event?->event_type,
                RuleField::Subject => $subject,
                RuleField::Channel => $channel->value,
                RuleField::Source => $event?->source->value,
            };

            return $value !== null && Str::contains($value, $rule->match_pattern, ignoreCase: true);
        });
    }
}
