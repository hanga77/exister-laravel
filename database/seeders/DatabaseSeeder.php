<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            SettingSeeder::class,
            CenterSeeder::class,
            GallerySeeder::class,
            ProjectSeeder::class,
            PageSeeder::class,
            TeamMemberSeeder::class,
        ]);
    }
}
