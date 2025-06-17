<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Dealership;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Сначала создаем роли
        $this->call(RoleSeeder::class);

        // // Создаем автосалоны

        // // Создаем администратора
        $admin = User::factory()->create([
            'name' => 'Администратор',
            'surname' => 'Администратор',
            'email' => 'admin@admin.com',
            'username' => 'admin',
            'password' => bcrypt('12345678'),
        ]);
        $admin->assignRole('Администратор');

        $admin->addMedia(public_path("factory/profile.jpg"))
            ->preservingOriginal()
            ->toMediaCollection('users');

        // Создаем остальных пользователей
        // User::factory(2)->create();

        $this->call([
            NotificationTypeSeeder::class,
            RoleNotificationSettingSeeder::class,
            RoleAccessSettingSeeder::class,
        ]);
    }
}
