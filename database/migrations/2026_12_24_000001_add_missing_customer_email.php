<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('customers', 'email')) {
            Schema::table('customers', fn (Blueprint $table) => $table->string('email')->nullable());
        }
    }

    public function down(): void
    {
        // Một số cơ sở dữ liệu đã có email từ trước. Giữ cột để không mất dữ liệu.
    }
};
