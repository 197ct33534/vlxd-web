<?php

namespace Database\Seeders;

use App\Models\StoreInfo;
use Illuminate\Database\Seeder;

class StoreInfoSeeder extends Seeder
{
    public function run(): void
    {
        StoreInfo::getOrCreateDefault();
    }
}
