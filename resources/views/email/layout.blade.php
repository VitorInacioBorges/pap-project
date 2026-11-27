<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('titulo', 'Projeto PAP · UEPG')</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f3f4f6; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1f2937; -webkit-font-smoothing: antialiased; line-height: 1.6;">
    <table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0" style="background-color: #f3f4f6; padding: 24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0" style="max-width: 600px; background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);">
                    <!-- Header -->
                    <tr>
                        <td style="background-color: #009A94; padding: 28px 32px; text-align: center;">
                            <h1 style="margin: 0; font-size: 24px; font-weight: 700; color: #ffffff; letter-spacing: 0.5px;">PROJETO PAP</h1>
                            <p style="margin: 6px 0 0 0; font-size: 13px; color: #e6f7f6; font-weight: 400;">Ambulatório de Saúde UEPG · Atenção à Saúde da Mulher</p>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding: 32px 32px 24px 32px;">
                            @yield('content')
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f9fafb; padding: 24px 32px; border-top: 1px solid #e5e7eb; text-align: center;">
                            <p style="margin: 0 0 6px 0; font-size: 12px; color: #6b7280; font-weight: 600;">
                                Ambulatório de Saúde UEPG — Prevenção e Educação na Atenção à Saúde da Mulher
                            </p>
                            <p style="margin: 0 0 8px 0; font-size: 11px; color: #9ca3af;">
                                Universidade Estadual de Ponta Grossa — UEPG
                            </p>
                            <p style="margin: 0; font-size: 11px; color: #9ca3af;">
                                Esta é uma mensagem automática do sistema. Por favor, não responda diretamente a este e-mail.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
