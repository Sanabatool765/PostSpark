<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * No users are seeded here — real accounts come from registration.
     * The first super admin is assigned manually (e.g. via tinker or the
     * Admin > Users panel's promote action), not auto-created.
     */
    public function run(): void
    {
        //
    }
}
