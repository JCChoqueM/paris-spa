<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsuariosSeeder extends Seeder
{
    public function run(): void
    {
        $usuarios = [
            [
                'name'     => 'Administrador',
                'email'    => 'admin@estetica.local',
                'password' => 'admin123',
                'rol'      => 'admin',
                'telefono' => '+591 7700-1000',
            ],
            [
                'name'     => 'Recepción',
                'email'    => 'recepcion@estetica.local',
                'password' => 'recepcion123',
                'rol'      => 'recepcionista',
                'telefono' => '+591 7700-2000',
            ],
            [
                'name'     => 'María Fernanda López',
                'email'    => 'maria@estetica.local',
                'password' => 'profesional123',
                'rol'      => 'profesional',
                'telefono' => '+591 7700-3000',
            ],
            [
                'name'     => 'Caja Principal',
                'email'    => 'cajero@estetica.local',
                'password' => 'cajero123',
                'rol'      => 'cajero',
                'telefono' => '+591 7700-4000',
            ],
        ];

        foreach ($usuarios as $u) {
            User::updateOrCreate(
                ['email' => $u['email']],
                [
                    'name'     => $u['name'],
                    'password' => Hash::make($u['password']),
                    'rol'      => $u['rol'],
                    'telefono' => $u['telefono'],
                    'activo'   => true,
                ]
            );
        }
    }
}
