<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_uid')->unique();
            $table->foreignId('merchant_id')->constrained()->restrictOnDelete();
            $table->enum('source', ['bkash', 'nagad', 'sslcommerz', 'banglaqr', 'npsb', 'stripe'])->index();
            $table->string('event_type');
            $table->text('endpoint_url');
            $table->unsignedSmallInteger('http_status')->index();
            $table->boolean('signature_valid');
            $table->unsignedInteger('latency_ms');
            $table->unsignedInteger('attempt_count')->default(1);
            $table->json('request_headers');
            $table->json('request_payload');
            $table->json('response_body');
            $table->timestamp('received_at')->index();
            $table->index(['merchant_id', 'received_at']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
    }
};
