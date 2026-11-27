@extends('email.layout')

@section('titulo', 'Sua senha foi alterada · Projeto PAP')

@section('content')
    <h2 style="margin: 0 0 16px 0; font-size: 20px; font-weight: 700; color: #111827;">
        Sua senha foi alterada com sucesso
    </h2>

    <p style="margin: 0 0 16px 0; font-size: 15px; color: #374151;">
        Olá{{ !empty($nome) ? ', ' . $nome : '' }}!
    </p>

    <p style="margin: 0 0 20px 0; font-size: 15px; color: #374151;">
        Confirmamos que a senha da sua conta de acesso ao sistema do <strong>Projeto PAP (Ambulatório UEPG)</strong> foi alterada recentemente.
    </p>

    <!-- Caixa Informativa -->
    <div style="background-color: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 16px 20px; margin-bottom: 24px;">
        <p style="margin: 0 0 6px 0; font-size: 14px; color: #166534; font-weight: 600;">
            ✓ Alteração concluída com êxito
        </p>
        <p style="margin: 0; font-size: 13px; color: #15803d;">
            Horário do registro: {{ now()->timezone('America/Sao_Paulo')->format('d/m/Y \à\s H:i') }} (Horário de Brasília)
        </p>
    </div>

    <div style="background-color: #fef2f2; border-left: 4px solid #ef4444; padding: 14px 16px; border-radius: 6px; margin-bottom: 20px;">
        <p style="margin: 0 0 6px 0; font-size: 13px; color: #991b1b; font-weight: 600;">
            Não reconhece esta operação?
        </p>
        <p style="margin: 0; font-size: 13px; color: #b91c1c;">
            Se você NÃO solicitou nem realizou esta alteração, entre em contato imediatamente com a administração do Ambulatório de Saúde UEPG para proteger sua conta.
        </p>
    </div>

    <!-- Botão de Ação -->
    <div style="text-align: center; margin-top: 24px;">
        <a href="{{ config('app.url') }}/login" style="display: inline-block; background-color: #009A94; color: #ffffff; text-decoration: none; font-size: 15px; font-weight: 600; padding: 12px 28px; border-radius: 8px;">
            Acessar o Sistema
        </a>
    </div>
@endsection
