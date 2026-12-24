<?php

namespace Database\Seeders;

use App\Models\StoreInfo;
use Illuminate\Database\Seeder;

class StoreInfoSeeder extends Seeder
{
    public function run(): void
    {
        if (StoreInfo::query()->exists()) {
            return;
        }

        StoreInfo::create([
            'name' => \App\Models\StoreInfo::DEFAULT_NAME,
            'phone' => \App\Models\StoreInfo::DEFAULT_PHONE,
            'address' => null,
            'zalo_oa_url' => null,
        ]);
    }
}
