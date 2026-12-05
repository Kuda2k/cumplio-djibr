<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Solo datos globales. La entidad y las cargas demo las crea `php artisan djibr:demo`. */
    public function run(): void
    {
        $this->call(FeriadosSeeder::class);
    }
}
