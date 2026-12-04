<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_info', function (Blueprint $table) {
            $table->string('bank_bin', 6)->nullable()->after('bank_name');
        });
    }

    public function down(): void
    {
        Schema::table('store_info', function (Blueprint $table) {
            $table->dropColumn('bank_bin');
        });
    }
};
