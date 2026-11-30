<?php

use App\Models\HistoricoAcao;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('permite que apenas o administrador acesse a listagem de logs na api', function () {
    entrarComo('admin');
    HistoricoAcao::registrar('criar_ficha', 'Ação de teste');

    $this->getJson('/api/logs')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.acao', 'criar_ficha');
});

it('recusa acesso a logs para medico e secretario com 403', function (string $cargo) {
    entrarComo($cargo);
    $this->getJson('/api/logs')->assertForbidden();
})->with(['medico', 'secretario', 'enfermeiro']);

it('exige autenticacao para consultar logs com 401', function () {
    $this->getJson('/api/logs')->assertUnauthorized();
});

it('registra log automaticamente ao cadastrar nova paciente', function () {
    $usuario = entrarComo('secretario');

    $this->postJson('/api/pacientes', [
        'email' => 'novapaciente@example.com',
        'senha' => 'senha-forte-123',
        'cpf' => '529.982.247-25',
        'dados_pessoais' => [
            'nome' => 'Juliana Costa',
            'data_nascimento' => '1995-05-10',
        ],
    ])->assertCreated();

    $this->assertDatabaseHas('historico_acoes', [
        'usuario_id' => $usuario->getKey(),
        'acao' => 'cadastrar_paciente',
        'entidade_tipo' => 'paciente',
    ]);
});

it('registra log automaticamente ao criar ficha clinica', function () {
    $usuario = entrarComo('medico');
    $paciente = novaPaciente(nome: 'Paciente Teste');

    $this->postJson("/api/pacientes/{$paciente->getKey()}/fichas", [
        'data_atendimento' => '2026-11-26T18:00:00.000Z',
        'observacoes' => 'Observação teste de auditoria',
        'dados_clinicos' => [
            'queixa_principal' => 'Rotina',
            'historia_atual' => 'Sem queixas',
        ],
    ])->assertCreated();

    $this->assertDatabaseHas('historico_acoes', [
        'usuario_id' => $usuario->getKey(),
        'acao' => 'criar_ficha',
        'entidade_tipo' => 'ficha',
    ]);
});

it('registra log ao editar, desativar e reativar paciente', function () {
    $usuario = entrarComo('admin');
    $paciente = novaPaciente(nome: 'Paciente Para Edicao');

    // Editar
    $this->putJson("/api/pacientes/{$paciente->getKey()}", [
        'dados_pessoais' => ['nome' => 'Nome Editado'],
    ])->assertOk();

    $this->assertDatabaseHas('historico_acoes', [
        'usuario_id' => $usuario->getKey(),
        'acao' => 'editar_paciente',
        'entidade_id' => (string) $paciente->getKey(),
    ]);

    // Desativar
    $this->deleteJson("/api/pacientes/{$paciente->getKey()}")->assertNoContent();

    $this->assertDatabaseHas('historico_acoes', [
        'usuario_id' => $usuario->getKey(),
        'acao' => 'desativar_paciente',
        'entidade_id' => (string) $paciente->getKey(),
    ]);

    // Reativar
    $this->postJson("/api/pacientes/{$paciente->getKey()}/reativar")->assertOk();

    $this->assertDatabaseHas('historico_acoes', [
        'usuario_id' => $usuario->getKey(),
        'acao' => 'reativar_paciente',
        'entidade_id' => (string) $paciente->getKey(),
    ]);
});

it('filtra logs por acao e termo de busca', function () {
    entrarComo('admin');
    HistoricoAcao::registrar('criar_ficha', 'Doutor criou ficha 10');
    HistoricoAcao::registrar('cadastrar_paciente', 'Secretário cadastrou Maria');

    $this->getJson('/api/logs?acao=criar_ficha')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.acao', 'criar_ficha');

    $this->getJson('/api/logs?busca=Maria')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.acao', 'cadastrar_paciente');
});

it('mostra a tela de logs com acesso exclusivo para o admin', function () {
    $this->get('/logs')
        ->assertOk()
        ->assertSee('data-cargos="admin"', false)
        ->assertSee('Histórico de Ações')
        ->assertSee('Exclusivo Administrador');
});
