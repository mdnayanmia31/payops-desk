<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('triage_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('match_field', ['event_type', 'subject', 'channel', 'source']);
            $table->string('match_pattern');
            $table->enum('assign_priority', ['low', 'normal', 'high', 'urgent']);
            $table->enum('assign_category', ['webhook_failure', 'mfs_checkout', 'gateway_ipn', 'qr_settlement', 'billing_stripe', 'api_auth', 'general']);
            $table->boolean('auto_escalate')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('triage_rules');
    }
};
