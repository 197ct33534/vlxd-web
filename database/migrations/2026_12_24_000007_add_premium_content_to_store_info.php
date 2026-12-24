<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_info', function (Blueprint $table) {
            $table->json('premium_photos')->nullable();
            $table->string('premium_brands')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('store_info', function (Blueprint $table) {
            $table->dropColumn(['premium_photos', 'premium_brands']);
        });
    }
};
