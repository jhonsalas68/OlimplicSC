<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesSeeder::class,
            CategorySeeder::class,
        ]);

        // Crear SuperAdmin inicial solo si no existe ninguno y se definió contraseña por entorno (o en local/testing)
        if (!User::role('SuperAdmin')->exists()) {
            $superAdminPassword = env('INITIAL_SUPERADMIN_PASSWORD');
            if (!$superAdminPassword && app()->environment(['local', 'testing'])) {
                $superAdminPassword = 'adm123';
            }

            if ($superAdminPassword) {
                $admin = User::firstOrCreate([
                    'email' => env('INITIAL_SUPERADMIN_EMAIL', 'admin@olimpicsc.com'),
                ], [
                    'name' => 'Administrador',
                    'last_name' => 'Principal',
                    'username' => env('INITIAL_SUPERADMIN_USERNAME', 'ADM01'),
                    'password' => Hash::make($superAdminPassword),
                    'is_active' => true,
                ]);
                $admin->assignRole('SuperAdmin');
            }
        }

        // Usuario de prueba solo en entornos locales o de testing (nunca en producción)
        if (app()->environment(['local', 'testing'])) {
            User::firstOrCreate([
                'email' => 'test@example.com',
            ], [
                'name' => 'Test User',
                'username' => 'testuser',
                'password' => Hash::make('1234567'),
            ]);
        }
    }
}
