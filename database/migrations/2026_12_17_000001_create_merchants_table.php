<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->enum('environment', ['live', 'sandbox']);
            $table->enum('plan_tier', ['starter', 'growth', 'enterprise']);
            $table->string('stripe_customer_id')->nullable()->unique();
            $table->text('webhook_secret');
            $table->string('contact_email');
            $table->string('telegram_handle');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchants');
    }
};
