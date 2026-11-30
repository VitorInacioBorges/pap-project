@extends('email.layout')

@section('titulo', 'Acesso ao Portal da Paciente · Projeto PAP')

@section('content')
    <h2 style="margin: 0 0 16px 0; font-size: 20px; font-weight: 700; color: #111827;">
        Acesso ao Portal da Paciente
    </h2>

    <p style="margin: 0 0 16px 0; font-size: 15px; color: #374151;">
        Olá! Seu acesso ao portal de saúde do Projeto PAP (Ambulatório UEPG) está pronto para ser utilizado.
    </p>

    <p style="margin: 0 0 20px 0; font-size: 15px; color: #374151;">
        No portal, você pode consultar suas informações cadastrais e acompanhar seus atendimentos. Utilize suas credenciais abaixo:
    </p>

    <!-- Caixa de Credenciais -->
    <div style="background-color: #fdf2f8; border: 2px solid #db2777; border-radius: 12px; padding: 20px; margin-bottom: 24px; text-align: left;">
        <table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0">
            <tr>
                <td style="padding-bottom: 12px;">
                    <span style="display: block; font-size: 12px; font-weight: 600; color: #be185d; text-transform: uppercase; letter-spacing: 0.5px;">E-mail de Login:</span>
                    <strong style="font-size: 17px; color: #111827;">{{ $email }}</strong>
                </td>
            </tr>
            <tr>
                <td>
                    <span style="display: block; font-size: 12px; font-weight: 600; color: #be185d; text-transform: uppercase; letter-spacing: 0.5px;">Senha Temporária:</span>
                    <strong style="font-size: 18px; color: #111827; font-family: monospace; letter-spacing: 1px;">{{ $senhaTemporaria }}</strong>
                </td>
            </tr>
        </table>
    </div>

    <!-- Botão de Ação -->
    <div style="text-align: center; margin-bottom: 24px;">
        <a href="{{ config('app.url') }}/login" style="display: inline-block; background-color: #db2777; color: #ffffff; text-decoration: none; font-size: 16px; font-weight: 600; padding: 14px 32px; border-radius: 10px; box-shadow: 0 2px 4px rgba(219, 39, 119, 0.2);">
            Entrar no Portal
        </a>
    </div>

    <div style="background-color: #f3f4f6; border-left: 4px solid #6b7280; padding: 12px 16px; border-radius: 6px; margin-bottom: 16px;">
        <p style="margin: 0; font-size: 13px; color: #4b5563;">
            <strong>Atenção:</strong> Ao entrar, você precisará escolher uma nova senha para proteger seu prontuário.
        </p>
    </div>
@endsection
