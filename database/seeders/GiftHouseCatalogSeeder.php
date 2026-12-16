<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeds the full Gift House Group catalog (about 1,670 products) from the snapshot in
 * database/seeders/data/gift-house-catalog.json and downloads missing product photos.
 * See App\Console\Commands\ImportGiftHouseCatalog (php artisan gifthouse:import).
 */
class GiftHouseCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->call('gifthouse:import');
    }
}
