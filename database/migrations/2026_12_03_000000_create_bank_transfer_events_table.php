<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_transfer_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('provider_event_id')->unique();
            $table->string('bank', 100);
            $table->dateTime('transaction_at');
            $table->string('account_number', 100)->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('reference_code')->nullable();
            $table->string('payment_code')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_transfer_events');
    }
};
