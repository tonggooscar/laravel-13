<?php

namespace Database\Seeders;

use App\Services\PricelistImporter;
use Illuminate\Database\Seeder;

class VoucherSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $importer = app(PricelistImporter::class);
        $importer->import(base_path('pricelist.xlsx'));
    }
}
