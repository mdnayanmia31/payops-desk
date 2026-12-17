<?php

namespace Tests\Feature;

use App\Enums\RuleField;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Models\Merchant;
use App\Models\Ticket;
use App\Models\TriageRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TriageRuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_engineers_can_create_edit_toggle_and_delete_rules(): void
    {
        $this->actingAs(User::factory()->create());
        $data = [
            'name' => 'SSLCommerz validation',
            'match_field' => 'event_type',
            'match_pattern' => 'sslcommerz.ipn.validation_failed',
            'assign_priority' => 'high',
            'assign_category' => 'gateway_ipn',
            'auto_escalate' => false,
            'is_active' => true,
        ];
        $this->post('/rules', $data)->assertRedirect('/rules');
        $rule = TriageRule::sole();
        $this->assertSame(RuleField::EventType, $rule->match_field);
        $this->assertSame(TicketPriority::High, $rule->assign_priority);
        $this->assertSame(TicketCategory::GatewayIpn, $rule->assign_category);

        $this->get('/rules')->assertInertia(fn (Assert $page) => $page
            ->component('rules/index')->has('rules', 1)->where('rules.0.is_active', true));
        $this->patch(route('rules.update', $rule), [
            ...$data, 'assign_priority' => 'urgent', 'auto_escalate' => true,
        ])->assertRedirect('/rules');
        $this->assertTrue($rule->refresh()->auto_escalate);
        $this->assertSame(TicketPriority::Urgent, $rule->assign_priority);

        foreach ([false, true] as $active) {
            $this->from('/rules')->patch(route('rules.toggle', $rule), ['is_active' => $active])->assertRedirect('/rules');
            $this->assertSame($active, $rule->refresh()->is_active);
        }
        $this->delete(route('rules.destroy', $rule))->assertRedirect('/rules');
        $this->assertDatabaseEmpty('triage_rules');
    }

    public function test_invalid_rule_inputs_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())->post('/rules', [
            'name' => ' ', 'match_field' => 'raw_sql', 'match_pattern' => '',
            'assign_priority' => 'emergency', 'assign_category' => 'cash', 'auto_escalate' => 'yes',
        ])->assertSessionHasErrors(['name', 'match_field', 'match_pattern', 'assign_priority', 'assign_category', 'auto_escalate']);
        $this->assertDatabaseEmpty('triage_rules');
    }

    public function test_disabled_channel_rule_stops_affecting_new_tickets_only(): void
    {
        $rule = TriageRule::factory()->create(['match_field' => 'channel', 'match_pattern' => 'telegram']);
        $request = [
            'merchant_id' => Merchant::factory()->create()->id,
            'channel' => 'telegram',
            'subject' => 'Wallet debit pending',
            'body' => 'Can you check our checkout receipt?',
        ];
        $this->actingAs(User::factory()->create())->post('/tickets', $request);
        $this->patch(route('rules.toggle', $rule), ['is_active' => false]);
        $this->post('/tickets', $request);
        $this->assertSame(TicketPriority::Urgent, Ticket::oldest('id')->first()->priority);
        $this->assertSame(TicketPriority::Normal, Ticket::latest('id')->first()->priority);
    }
}
