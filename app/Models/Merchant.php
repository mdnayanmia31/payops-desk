<?php

namespace App\Models;

use App\Enums\MerchantEnvironment;
use App\Enums\PlanTier;
use Database\Factories\MerchantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property MerchantEnvironment $environment
 * @property PlanTier $plan_tier
 */
#[Hidden(['webhook_secret'])]
#[Fillable([
    'name',
    'slug',
    'environment',
    'plan_tier',
    'stripe_customer_id',
    'webhook_secret',
    'contact_email',
    'telegram_handle',
])]
class Merchant extends Model
{
    /** @use HasFactory<MerchantFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'environment' => MerchantEnvironment::class,
            'plan_tier' => PlanTier::class,
            'webhook_secret' => 'encrypted',
        ];
    }

    /** @return HasMany<WebhookEvent, $this> */
    public function webhookEvents(): HasMany
    {
        return $this->hasMany(WebhookEvent::class);
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
