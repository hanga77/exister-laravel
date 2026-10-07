<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donation_pledges', function (Blueprint $table) {
            $table->id();
            $table->string('donor_name')->nullable();
            $table->string('donor_email')->nullable();
            $table->string('donor_phone', 30)->nullable();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('XAF');
            $table->string('channel', 20);
            $table->string('status', 20)->default('active');
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('paypal_subscription_id')->nullable();
            $table->date('next_reminder_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donation_pledges');
    }
};
