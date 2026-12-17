<?php

namespace Database\Factories;

use App\Enums\MerchantEnvironment;
use App\Enums\PlanTier;
use App\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Merchant> */
class MerchantFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $slug = 'sylhet-tea-'.fake()->unique()->numberBetween(10000, 99999);

        return [
            'name' => 'Sylhet Tea Direct',
            'slug' => $slug,
            'environment' => MerchantEnvironment::Sandbox,
            'plan_tier' => PlanTier::Growth,
            'webhook_secret' => Str::random(40),
            'contact_email' => 'habibur@'.$slug.'.example',
            'telegram_handle' => '@habibur_sylhet',
        ];
    }
}
