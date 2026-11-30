@extends('email.layout')

@section('titulo', 'Bem-vindo(a) ao Projeto PAP')

@section('content')
    <h2 style="margin: 0 0 16px 0; font-size: 20px; font-weight: 700; color: #111827;">
        Bem-vindo(a) à equipe do Projeto PAP!
    </h2>

    <p style="margin: 0 0 16px 0; font-size: 15px; color: #374151;">
        Seu cadastro de colaborador no sistema do Ambulatório de Saúde da Mulher foi realizado com sucesso.
    </p>

    <p style="margin: 0 0 20px 0; font-size: 15px; color: #374151;">
        Para acessar o sistema pela primeira vez, utilize as credenciais provisórias abaixo:
    </p>

    <!-- Caixa de Credenciais -->
    <div style="background-color: #f0faf9; border: 2px solid #009A94; border-radius: 12px; padding: 20px; margin-bottom: 24px; text-align: left;">
        <table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0">
            <tr>
                <td style="padding-bottom: 12px;">
                    <span style="display: block; font-size: 12px; font-weight: 600; color: #007a75; text-transform: uppercase; letter-spacing: 0.5px;">Identificador de Acesso:</span>
                    <strong style="font-size: 18px; color: #111827; font-family: monospace;">{{ $identificador }}</strong>
                </td>
            </tr>
            <tr>
                <td>
                    <span style="display: block; font-size: 12px; font-weight: 600; color: #007a75; text-transform: uppercase; letter-spacing: 0.5px;">Senha Temporária:</span>
                    <strong style="font-size: 18px; color: #111827; font-family: monospace; letter-spacing: 1px;">{{ $senha }}</strong>
                </td>
            </tr>
        </table>
    </div>

    <!-- Botão de Ação -->
    <div style="text-align: center; margin-bottom: 24px;">
        <a href="{{ config('app.url') }}/login" style="display: inline-block; background-color: #009A94; color: #ffffff; text-decoration: none; font-size: 16px; font-weight: 600; padding: 14px 32px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0, 154, 148, 0.2);">
            Acessar o Sistema
        </a>
    </div>

    <div style="background-color: #fffbeb; border-left: 4px solid #f59e0b; padding: 12px 16px; border-radius: 6px; margin-bottom: 16px;">
        <p style="margin: 0; font-size: 13px; color: #92400e;">
            <strong>Aviso de segurança:</strong> Por exigência do sistema, ao realizar o primeiro acesso você deverá cadastrar uma nova senha pessoal definitiva.
        </p>
    </div>
@endsection
