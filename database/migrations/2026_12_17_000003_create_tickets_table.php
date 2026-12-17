<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('merchant_id')->constrained()->restrictOnDelete();
            $table->foreignId('webhook_event_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->foreignId('assignee_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->enum('channel', ['telegram', 'email', 'api_alert']);
            $table->string('subject');
            $table->enum('status', ['open', 'investigating', 'waiting_customer', 'escalated', 'resolved'])->default('open')->index();
            $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
            $table->enum('category', ['webhook_failure', 'mfs_checkout', 'gateway_ipn', 'qr_settlement', 'billing_stripe', 'api_auth', 'general'])->default('general');
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->string('escalated_issue_ref')->nullable();
            $table->index(['merchant_id', 'created_at']);
            $table->index(['first_response_at', 'created_at']);
            $table->index('updated_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
