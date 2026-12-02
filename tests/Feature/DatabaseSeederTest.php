<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('cria o primeiro administrador que consegue fazer login', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('alias', 'admin')->sole();

    expect($admin->cargo)->toBe('admin')
        ->and($admin->email)->toBe('admin@pap.local')
        ->and($admin->ativo)->toBeTrue()
        ->and($admin->first_login)->toBeTrue();

    $this->postJson('/api/login', ['alias' => 'admin', 'senha' => 'admin12345'])
        ->assertOk()
        ->assertJsonPath('first_login', true);
});

it('nao duplica o administrador ao rodar o seeder de novo', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('alias', 'admin')->count())->toBe(1);
});
