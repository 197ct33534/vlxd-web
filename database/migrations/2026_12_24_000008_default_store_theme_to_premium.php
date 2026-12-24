<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Only set the default for new rows. Keep the theme chosen in admin.
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE store_info ALTER COLUMN landing_theme SET DEFAULT 'premium'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE store_info ALTER COLUMN landing_theme SET DEFAULT 'depot'");
        }
    }
};
