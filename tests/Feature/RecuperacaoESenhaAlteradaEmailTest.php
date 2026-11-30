<?php

use App\Mail\RecuperacaoSenhaMail;
use App\Mail\SenhaAlteradaMail;
use App\Mail\SenhaTemporariaPaciente;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('envia email de confirmacao de senha alterada para colaborador', function () {
    Mail::fake();

    $user = User::query()->create([
        'alias' => 'MD-12345678',
        'nome' => 'Dr. Carlos Medico',
        'email' => 'medico@exemplo.com',
        'senha' => Hash::make('senha-antiga-123'),
        'cargo' => 'medico',
        'ativo' => true,
        'first_login' => false,
    ]);

    Sanctum::actingAs($user);

    $this->postJson('/api/alterar-senha', [
        'senha_atual' => 'senha-antiga-123',
        'nova_senha' => 'nova-senha-segura-456',
        'nova_senha_confirmation' => 'nova-senha-segura-456',
    ])->assertOk();

    Mail::assertQueued(SenhaAlteradaMail::class, function ($mail) {
        return $mail->hasTo('medico@exemplo.com')
            && $mail->nome === 'Dr. Carlos Medico'
            && $mail->isPaciente === false;
    });
});

it('envia email de confirmacao de senha alterada para paciente', function () {
    Mail::fake();

    $paciente = Paciente::query()->create([
        'email' => 'paciente@exemplo.com',
        'senha' => 'senha-antiga-123',
        'cpf' => '12345678901',
        'first_login' => false,
    ]);

    Sanctum::actingAs($paciente);

    $this->postJson('/api/pacientes/alterar-senha', [
        'senha_atual' => 'senha-antiga-123',
        'nova_senha' => 'nova-senha-segura-456',
        'nova_senha_confirmation' => 'nova-senha-segura-456',
    ])->assertOk();

    Mail::assertQueued(SenhaAlteradaMail::class, function ($mail) {
        return $mail->hasTo('paciente@exemplo.com')
            && $mail->isPaciente === true;
    });
});

it('permite colaborador esquecido recuperar senha por alias e receber email com nova senha', function () {
    Mail::fake();

    $user = User::query()->create([
        'alias' => 'SE-99887766',
        'nome' => 'Maria Secretaria',
        'email' => 'maria@exemplo.com',
        'senha' => Hash::make('senha-que-ela-esqueceu'),
        'cargo' => 'secretario',
        'ativo' => true,
        'first_login' => false,
    ]);
    $user->createToken('antigo-token');

    $response = $this->postJson('/api/recuperar-senha', [
        'login' => 'SE-99887766',
    ]);

    $response->assertOk()
        ->assertJsonPath('message', 'Se o cadastro existir em nosso sistema, uma nova senha temporária foi enviada para o e-mail cadastrado.');

    $user->refresh();
    expect($user->first_login)->toBeTrue();
    $this->assertDatabaseCount('personal_access_tokens', 0);

    $senhaEnviada = null;
    Mail::assertQueued(RecuperacaoSenhaMail::class, function ($mail) use ($user, &$senhaEnviada) {
        $senhaEnviada = $mail->senhaTemporaria;

        return $mail->hasTo('maria@exemplo.com')
            && $mail->identificador === 'SE-99887766'
            && Hash::check($senhaEnviada, $user->senha);
    });

    expect(strlen($senhaEnviada))->toBeGreaterThanOrEqual(12);

    // Consegue logar com a nova senha temporária e first_login vem true
    $login = $this->postJson('/api/login', [
        'alias' => 'SE-99887766',
        'senha' => $senhaEnviada,
    ])->assertOk();

    expect($login->json('first_login'))->toBeTrue();
});

it('permite colaborador recuperar senha informando seu email', function () {
    Mail::fake();

    $user = User::query()->create([
        'alias' => 'AD-11223344',
        'nome' => 'Admin Sistema',
        'email' => 'admin@pap.local',
        'senha' => Hash::make('senha-antiga'),
        'cargo' => 'admin',
        'ativo' => true,
    ]);

    $this->postJson('/api/recuperar-senha', [
        'login' => 'admin@pap.local',
    ])->assertOk();

    Mail::assertQueued(RecuperacaoSenhaMail::class, fn ($mail) => $mail->hasTo('admin@pap.local'));
});

it('permite paciente esquecida recuperar senha por email', function () {
    Mail::fake();

    $paciente = Paciente::query()->create([
        'email' => 'paciente.recuperar@exemplo.com',
        'senha' => 'senha-antiga',
        'cpf' => '98765432100',
        'first_login' => false,
    ]);

    $this->postJson('/api/recuperar-senha', [
        'login' => 'paciente.recuperar@exemplo.com',
    ])->assertOk();

    $paciente->refresh();
    expect($paciente->first_login)->toBeTrue();

    Mail::assertQueued(SenhaTemporariaPaciente::class, function ($mail) {
        return $mail->hasTo('paciente.recuperar@exemplo.com');
    });
});

it('retorna mensagem padrao e nao envia email se usuario nao for encontrado', function () {
    Mail::fake();

    $response = $this->postJson('/api/recuperar-senha', [
        'login' => 'fantasma@exemplo.com',
    ]);

    $response->assertOk()
        ->assertJsonPath('message', 'Se o cadastro existir em nosso sistema, uma nova senha temporária foi enviada para o e-mail cadastrado.');

    Mail::assertNothingQueued();
});

it('nao envia email se colaborador estiver inativo', function () {
    Mail::fake();

    $user = User::query()->create([
        'alias' => 'SE-00000000',
        'email' => 'inativo@exemplo.com',
        'senha' => Hash::make('senha'),
        'cargo' => 'secretario',
        'ativo' => false,
    ]);

    $this->postJson('/api/recuperar-senha', [
        'login' => 'SE-00000000',
    ])->assertOk();

    Mail::assertNothingQueued();
});

it('renderiza corretamente os templates de email com escape e informacoes de seguranca', function () {
    $mailAlterada = new SenhaAlteradaMail('Maria & João', false);
    $htmlAlterada = $mailAlterada->render();
    expect($htmlAlterada)->toContain('Maria &amp; João', 'Sua senha foi alterada com sucesso');

    $mailRecuperacao = new RecuperacaoSenhaMail('SE-12345678', 'Senha<Temp>&123', 'Carlos');
    $htmlRecuperacao = $mailRecuperacao->render();
    expect($htmlRecuperacao)->toContain('SE-12345678', 'Senha&lt;Temp&gt;&amp;123', 'Recuperação de Senha');
});
