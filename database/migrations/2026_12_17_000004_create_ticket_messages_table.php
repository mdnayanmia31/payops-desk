<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->enum('author_type', ['customer', 'agent', 'ai_draft']);
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('visibility', ['public', 'internal']);
            $table->text('body');
            $table->enum('ai_review_status', ['pending', 'approved', 'edited', 'rejected'])->nullable();
            $table->enum('ai_failure_reason', ['hallucination', 'wrong_tone', 'stale_docs', 'missed_edge_case', 'none'])->nullable();
            $table->text('edited_body')->nullable();
            $table->index(['ticket_id', 'created_at']);
            $table->index(['author_type', 'ai_review_status']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_messages');
    }
};
