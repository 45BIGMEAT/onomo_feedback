<?php

namespace Database\Seeders;

use App\Models\RestaurantSetting;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Placeholders only (no invented hotel details): 10 tables and no manager phone until the
 * real values are entered. To create the first administrator, set ADMIN_EMAIL and
 * ADMIN_PASSWORD in .env before running `php artisan db:seed`, then remove them again.
 * Safe to run repeatedly.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        RestaurantSetting::firstOrCreate([], ['manager_phone' => env('ONOMO_MANAGER_PHONE') ?: null]);

        for ($n = 1; $n <= (int) config('onomo.seed_tables'); $n++) {
            RestaurantTable::firstOrCreate(['number' => str_pad((string) $n, 2, '0', STR_PAD_LEFT)], ['is_active' => true]);
        }

        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if ($email && $password && ! User::where('email', strtolower($email))->exists()) {
            $user = new User(['name' => env('ADMIN_NAME', 'Administrator'), 'email' => strtolower($email), 'password' => $password]);
            $user->forceFill(['role' => 'administrator', 'is_active' => true])->save();
        }
    }
}
