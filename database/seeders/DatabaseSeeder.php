<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(DummyDataSeeder::class);

        // Seeded products set stock directly; give it opening balances in the default warehouse.
        \App\Inventory\Reconcile::openingBalances();
    }
}
