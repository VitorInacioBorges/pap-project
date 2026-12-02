<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Cria o primeiro administrador, caso ainda não exista um com o alias "admin".
     * A senha é temporária: o primeiro login exige a troca.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['alias' => 'admin'],
            [
                'nome' => 'Administrador',
                'email' => 'admin@pap.local',
                'senha' => 'admin12345',
                'cargo' => 'admin',
            ],
        );
    }
}
