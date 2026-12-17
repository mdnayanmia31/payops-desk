<?php

namespace Database\Seeders;

use App\Models\TriageRule;
use Illuminate\Database\Seeder;

class TriageRuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            ['bKash debit reconciliation', 'bkash.payment.execution_timeout', 'urgent', 'mfs_checkout', false],
            ['SSLCommerz IPN verification', 'sslcommerz.ipn.validation_failed', 'high', 'gateway_ipn', false],
            ['BanglaQR settlement delay', 'banglaqr.settlement.timeout', 'high', 'qr_settlement', false],
            ['NPSB transfer rejection', 'npsb.transfer.rejected', 'high', 'webhook_failure', false],
            ['Stripe dispute opened', 'charge.dispute.created', 'urgent', 'billing_stripe', true],
        ];

        foreach ($rules as [$name, $type, $priority, $category, $escalate]) {
            TriageRule::create([
                'name' => $name,
                'match_field' => 'event_type',
                'match_pattern' => $type,
                'assign_priority' => $priority,
                'assign_category' => $category,
                'auto_escalate' => $escalate,
                'is_active' => true,
            ]);
        }
    }
}
