<?php

namespace Database\Seeders;

use Database\Seeders\FaqSeeder;
use Illuminate\Database\Seeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\MemberSeeder;
use Database\Seeders\FeaturesSeeder;
use Database\Seeders\MdSymbolsSeeder;
use Database\Seeders\RolesTableSeeder;
use Database\Seeders\UsersTableSeeder;
use Database\Seeders\StocksTableSeeder;
use Database\Seeders\ModulesTableSeeder;
use Database\Seeders\SettingsTableSeeder;
use Database\Seeders\PermissionsTableSeeder;
use Database\Seeders\MembershipPaymentSeeder;
use Database\Seeders\MdCompanyOverviewsSeeder;
use Database\Seeders\ModelHasRolesTableSeeder;
use Database\Seeders\MembershipPlansTableSeeder;
use Database\Seeders\MembershipPlanDetailsSeeder;
use Database\Seeders\RoleHasPermissionsTableSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call([
            // Need Use CMS Seeders
            RolesTableSeeder::class,
            ModulesTableSeeder::class,
            PermissionsTableSeeder::class,
            UsersTableSeeder::class,
            RoleHasPermissionsTableSeeder::class,
            ModelHasRolesTableSeeder::class,
            SettingsTableSeeder::class,
            StocksTableSeeder::class,
            MembershipPlansTableSeeder::class,
            FeaturesSeeder::class,
            MembershipPlanDetailsSeeder::class,
            FaqSeeder::class,
            PageSeeder::class,
            MemberSeeder::class,
            MembershipSeeder::class,
            MembershipPaymentSeeder::class,
            MdSymbolsSeeder::class,
            MdCompanyOverviewsSeeder::class
        ]);
    }
}
