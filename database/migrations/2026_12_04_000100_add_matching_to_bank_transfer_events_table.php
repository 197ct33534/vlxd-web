<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank_transfer_events', function (Blueprint $table) {
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            // unique: một giao dịch ngân hàng chỉ tạo/gắn tối đa một phiếu thu.
            $table->foreignId('payment_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamp('matched_at')->nullable();
            $table->string('match_source', 10)->nullable();
            $table->unsignedBigInteger('debt_before_match')->nullable();
            $table->timestamp('ignored_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bank_transfer_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_id');
            $table->dropConstrainedForeignId('project_id');
            $table->dropColumn(['matched_at', 'match_source', 'debt_before_match', 'ignored_at']);
        });
    }
};
