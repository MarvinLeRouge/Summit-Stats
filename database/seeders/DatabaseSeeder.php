<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeds the operator account defined in .env. No default test account: it would be an owner with a known password.
     */
    public function run(): void
    {
        $this->call(UserSeeder::class);
    }
}
