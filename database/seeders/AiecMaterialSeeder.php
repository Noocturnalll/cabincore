<?php

namespace Database\Seeders;

use App\Models\AiecMaterial;
use Illuminate\Database\Seeder;

class AiecMaterialSeeder extends Seeder
{
    public function run(): void
    {
        AiecMaterial::ensureDefaultCatalogSeeded();
    }
}
