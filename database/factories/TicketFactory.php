<?php

namespace Database\Factories;

use App\Enums\TicketCategory;
use App\Enums\TicketChannel;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Merchant;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Ticket> */
class TicketFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'reference' => 'PO-'.fake()->unique()->numberBetween(10000, 999999),
            'merchant_id' => Merchant::factory(),
            'channel' => TicketChannel::Telegram,
            'subject' => 'Customer debited but checkout still pending',
            'status' => TicketStatus::Open,
            'priority' => TicketPriority::Normal,
            'category' => TicketCategory::MfsCheckout,
        ];
    }
}
