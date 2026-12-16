<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    /**
     * Crea el usuario propietario de la finca.
     * Las credenciales se leen del .env.
     */
    public function run(): void
    {
        $password = config('services.admin.password');

        if (blank($password)) {
            throw new RuntimeException('Define ADMIN_PASSWORD en .env antes de ejecutar el seeder.');
        }

        User::updateOrCreate(
            ['email' => config('services.admin.email')],
            [
                'name'     => config('services.admin.name'),
                'password' => Hash::make($password),
            ]
        );
    }
}
