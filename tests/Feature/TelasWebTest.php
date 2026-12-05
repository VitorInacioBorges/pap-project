<?php

it('abre cada tela sem autenticacao no servidor', function (string $url) {
    $this->get($url)->assertOk();
})->with(['/login', '/inicio', '/pacientes', '/configuracoes', '/paciente']);

it('usa o layout protegido nas telas internas', function (string $url) {
    $this->get($url)
        ->assertOk()
        ->assertSee('id="app-conteudo"', false)
        ->assertSee('id="carregando"', false);
})->with(['/inicio', '/pacientes', '/configuracoes', '/paciente', '/creditos']);

it('abre os créditos pelo último link do menu lateral', function () {
    $this->get('/inicio')->assertSeeInOrder([
        'Configurações',
        'href="'.route('creditos').'"',
        'Créditos',
    ], false);

    $this->get(route('creditos'))
        ->assertOk()
        ->assertSeeInOrder([
            'Equipe de desenvolvimento',
            'Vitor Inacio Borges',
            'Anna Carolina Strack Haus',
            'Coordenação e supervisão',
            'José Carlos Ferreira da Rocha',
        ]);
});

it('permite acesso de secretario medico academico e admin a tela de pacientes', function () {
    $this->get('/pacientes')->assertSee('data-cargos="secretario,medico,academico,admin"', false);
});

it('marca o portal como tela de paciente', function () {
    $this->get('/paciente')->assertSee('data-tipo="paciente"', false);
});
