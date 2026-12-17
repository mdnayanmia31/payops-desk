<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('escalation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->restrictOnDelete();
            $table->enum('target', ['linear', 'slack', 'telegram']);
            $table->string('external_ref')->nullable();
            $table->json('payload_sent');
            $table->enum('delivery_status', ['logged_dry_run', 'sent', 'failed']);
            $table->index(['ticket_id', 'created_at']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escalation_logs');
    }
};
