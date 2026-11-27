@extends('email.layout')

@section('titulo', 'Recuperação de Senha · Projeto PAP')

@section('content')
    <h2 style="margin: 0 0 16px 0; font-size: 20px; font-weight: 700; color: #111827;">
        Recuperação de Senha de Acesso
    </h2>

    <p style="margin: 0 0 16px 0; font-size: 15px; color: #374151;">
        Olá{{ !empty($nome) ? ', ' . $nome : '' }}!
    </p>

    <p style="margin: 0 0 20px 0; font-size: 15px; color: #374151;">
        Recebemos uma solicitação para redefinir a senha de acesso à sua conta no sistema do <strong>Projeto PAP</strong>.
    </p>

    <!-- Caixa de Credenciais Temporárias -->
    <div style="background-color: #f0faf9; border: 2px solid #009A94; border-radius: 12px; padding: 20px; margin-bottom: 24px; text-align: left;">
        <table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0">
            <tr>
                <td style="padding-bottom: 12px;">
                    <span style="display: block; font-size: 12px; font-weight: 600; color: #007a75; text-transform: uppercase; letter-spacing: 0.5px;">Identificador / Usuário:</span>
                    <strong style="font-size: 18px; color: #111827; font-family: monospace;">{{ $identificador }}</strong>
                </td>
            </tr>
            <tr>
                <td>
                    <span style="display: block; font-size: 12px; font-weight: 600; color: #007a75; text-transform: uppercase; letter-spacing: 0.5px;">Nova Senha Temporária:</span>
                    <strong style="font-size: 18px; color: #111827; font-family: monospace; letter-spacing: 1px;">{{ $senhaTemporaria }}</strong>
                </td>
            </tr>
        </table>
    </div>

    <!-- Botão de Ação -->
    <div style="text-align: center; margin-bottom: 24px;">
        <a href="{{ config('app.url') }}/login" style="display: inline-block; background-color: #009A94; color: #ffffff; text-decoration: none; font-size: 16px; font-weight: 600; padding: 14px 32px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0, 154, 148, 0.2);">
            Acessar e Definir Nova Senha
        </a>
    </div>

    <div style="background-color: #fffbeb; border-left: 4px solid #f59e0b; padding: 12px 16px; border-radius: 6px; margin-bottom: 16px;">
        <p style="margin: 0; font-size: 13px; color: #92400e;">
            <strong>Importante:</strong> Esta é uma senha temporária. Ao fazer login, você será orientado(a) a escolher sua nova senha definitiva. Se você não solicitou esta redefinição, contate a administração imediatamente.
        </p>
    </div>
@endsection
