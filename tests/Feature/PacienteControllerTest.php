<?php

use App\Mail\SenhaTemporariaPaciente;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('cria um paciente para um usuario secretario e nao retorna a senha', function () {
    $secretario = User::query()->create([
        'alias' => 'SE-1234567',
        'email' => 'secretario@example.com',
        'cargo' => 'secretario',
        'ativo' => true,
    ]);

    Sanctum::actingAs($secretario->refresh()->forceFill(['first_login' => false]));

    $response = $this->postJson('/api/pacientes', [
        'email' => 'paciente@example.com',
        'senha' => 'senha-segura-123',
        'cpf' => '12345678909',
    ]);

    $response->assertCreated()
        ->assertJsonMissingPath('senha')
        ->assertJsonPath('email', 'paciente@example.com');

    $codigoPaciente = $response->json('codigo_paciente');
    expect($codigoPaciente)->toMatch('/^PA-[A-Za-z0-9]{8}$/');

    $this->assertDatabaseHas('pacientes', [
        'email' => 'paciente@example.com',
        'cpf' => '123.456.789-09',
        'codigo_paciente' => $codigoPaciente,
    ]);
});

it('retorna 401 ao tentar criar paciente sem autenticacao', function () {
    $this->postJson('/api/pacientes', [])
        ->assertUnauthorized();
});

it('retorna 403 ao tentar criar paciente sem cargo secretario', function () {
    $medico = User::query()->create([
        'alias' => 'ME-1234567',
        'email' => 'medico@example.com',
        'cargo' => 'medico',
        'ativo' => true,
    ]);

    Sanctum::actingAs($medico->refresh()->forceFill(['first_login' => false]));

    $this->postJson('/api/pacientes', [])
        ->assertForbidden();
});

it('retorna erros de validacao para os campos obrigatorios', function () {
    $secretario = User::query()->create([
        'alias' => 'SE-7654321',
        'email' => 'outro@example.com',
        'cargo' => 'secretario',
        'ativo' => true,
    ]);

    Sanctum::actingAs($secretario->refresh()->forceFill(['first_login' => false]));

    $this->postJson('/api/pacientes', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'cpf']);
});

it('lista e consulta pacientes com seus dados pessoais', function () {
    $secretario = User::query()->create([
        'alias' => 'SE-8877665',
        'email' => 'secretario-lista@example.com',
        'cargo' => 'secretario',
        'ativo' => true,
    ]);
    $paciente = Paciente::query()->create([
        'email' => 'paciente-lista@example.com',
        'senha' => 'senha-segura-123',
        'cpf' => '98765432100',
    ]);
    $paciente->dadosPessoais()->create([
        'nome' => 'Joao da Silva',
        'data_nascimento' => '1985-03-20',
    ]);

    Sanctum::actingAs($secretario->refresh()->forceFill(['first_login' => false]));

    $this->getJson('/api/pacientes')
        ->assertOk()
        ->assertJsonPath('data.0.email', 'paciente-lista@example.com');

    $this->getJson("/api/pacientes/{$paciente->getKey()}")
        ->assertOk()
        ->assertJsonPath('dados_pessoais.nome', 'Joao da Silva')
        ->assertJsonMissingPath('senha');
});

it('atualiza e exclui logicamente um paciente', function () {
    $secretario = User::query()->create([
        'alias' => 'SE-6677889',
        'email' => 'secretario-altera@example.com',
        'cargo' => 'secretario',
        'ativo' => true,
    ]);
    $paciente = Paciente::query()->create([
        'email' => 'paciente-antigo@example.com',
        'senha' => 'senha-segura-123',
        'cpf' => '99887766554',
    ]);

    Sanctum::actingAs($secretario->refresh()->forceFill(['first_login' => false]));

    $this->putJson("/api/pacientes/{$paciente->getKey()}", [
        'email' => 'paciente-novo@example.com',
    ])->assertOk()
        ->assertJsonPath('email', 'paciente-novo@example.com')
        ->assertJsonMissingPath('senha');

    $this->assertDatabaseHas('pacientes', [
        'id_paciente' => $paciente->getKey(),
        'email' => 'paciente-novo@example.com',
    ]);

    $this->deleteJson("/api/pacientes/{$paciente->getKey()}")
        ->assertNoContent();

    $this->assertSoftDeleted('pacientes', ['id_paciente' => $paciente->getKey()]);
});

it('cadastra paciente sem senha manual e envia senha temporaria aleatoria por email', function () {
    Mail::fake();
    entrarComo('secretario');

    $resposta = $this->postJson('/api/pacientes', [
        'email' => 'paciente.auto@example.com',
        'cpf' => '123.456.789-09',
        'dados_pessoais' => [
            'nome' => 'Paciente Sem Senha Manual',
            'data_nascimento' => '1992-04-15',
        ],
    ])->assertCreated();

    $paciente = Paciente::where('email', 'paciente.auto@example.com')->firstOrFail();
    expect($paciente->senha)->not->toBeEmpty();
    expect($paciente->first_login)->toBeTrue();

    Mail::assertQueued(SenhaTemporariaPaciente::class, function ($mail) {
        return $mail->hasTo('paciente.auto@example.com') && ! empty($mail->senhaTemporaria);
    });
});

it('medico e academico podem reenviar senha temporaria para a paciente', function (string $cargo) {
    Mail::fake();
    entrarComo($cargo);
    $paciente = novaPaciente(nome: 'Paciente Reenvio');

    $this->postJson("/api/pacientes/{$paciente->getKey()}/reenviar-senha")
        ->assertOk()
        ->assertJsonPath('message', fn ($msg) => str_contains($msg, 'Nova senha temporária colocada na fila'));

    Mail::assertQueued(SenhaTemporariaPaciente::class, fn ($mail) => $mail->hasTo($paciente->email));
})->with(['medico', 'academico', 'secretario', 'admin']);
