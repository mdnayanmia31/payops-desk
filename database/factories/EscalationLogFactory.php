<?php

namespace Database\Factories;

use App\Enums\DeliveryStatus;
use App\Enums\EscalationTarget;
use App\Models\EscalationLog;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EscalationLog> */
class EscalationLogFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'target' => EscalationTarget::Linear,
            'external_ref' => 'ENG-'.fake()->unique()->numberBetween(400, 9999),
            'payload_sent' => ['title' => 'Reconcile bKash debit after timeout'],
            'delivery_status' => DeliveryStatus::LoggedDryRun,
        ];
    }
}
