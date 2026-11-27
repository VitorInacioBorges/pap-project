<?php

namespace App\Http\Controllers;

use App\Mail\RecuperacaoSenhaMail;
use App\Mail\SenhaTemporariaPaciente;
use App\Models\HistoricoAcao;
use App\Models\Paciente;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request, AuthService $service): JsonResponse
    {
        $dados = $request->validate([
            'alias' => ['nullable', 'required_without:email', 'string'],
            'email' => ['nullable', 'required_without:alias', 'email'],
            'senha' => ['required', 'string'],
        ]);

        if (isset($dados['alias']) === isset($dados['email'])) {
            throw ValidationException::withMessages([
                'alias' => 'Informe alias ou e-mail, mas não ambos.',
                'email' => 'Informe alias ou e-mail, mas não ambos.',
            ]);
        }

        $resposta = $service->autenticar(
            $dados['alias'] ?? null,
            $dados['email'] ?? null,
            $dados['senha'],
        );

        if ($resposta === null) {
            return response()->json(['erro' => 'Credenciais inválidas.'], 401);
        }

        return response()->json($resposta);
    }

    public function alterarSenha(Request $request, AuthService $service): JsonResponse
    {
        $validated = $request->validate([
            'senha_atual' => ['required', 'string'],
            'nova_senha' => ['required', 'string', 'min:8', 'confirmed', 'different:senha_atual'],
        ]);

        $usuario = $request->user();
        abort_unless($usuario instanceof User || $usuario instanceof Paciente, 403);

        $token = $service->alterarSenha(
            $usuario,
            $validated['senha_atual'],
            $validated['nova_senha'],
        );

        return response()->json([
            'message' => 'Senha alterada com sucesso.',
            'first_login' => false,
            'token' => $token,
        ]);
    }

    public function recuperarSenha(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'login' => ['required', 'string', 'max:255'],
        ]);

        $login = trim($dados['login']);

        // 1. Procura colaborador por alias ou email
        $colaborador = User::query()
            ->where('alias', $login)
            ->orWhere('email', $login)
            ->first();

        if ($colaborador && $colaborador->ativo) {
            $senhaTemporaria = Str::password(12);
            $colaborador->update([
                'senha' => $senhaTemporaria,
                'first_login' => true,
            ]);

            $colaborador->tokens()->delete();

            if (! empty($colaborador->email)) {
                Mail::to($colaborador->email)->queue(new RecuperacaoSenhaMail(
                    identificador: $colaborador->alias ?? $colaborador->email,
                    senhaTemporaria: $senhaTemporaria,
                    nome: $colaborador->nome,
                ));
            }

            HistoricoAcao::registrar(
                'recuperar_senha',
                "Recuperação de senha solicitada para o colaborador {$colaborador->alias} ({$colaborador->email})",
                'colaborador',
                $colaborador->id_usuario,
                ['alias' => $colaborador->alias, 'email' => $colaborador->email],
                $colaborador
            );

            return response()->json([
                'message' => 'Se o cadastro existir em nosso sistema, uma nova senha temporária foi enviada para o e-mail cadastrado.',
            ]);
        }

        // 2. Procura paciente por email ou CPF
        $cpfLimpo = preg_replace('/\D/', '', $login);
        $paciente = Paciente::query()
            ->where('email', $login)
            ->when($cpfLimpo !== '', fn ($q) => $q->orWhere('cpf', $cpfLimpo))
            ->first();

        if ($paciente && ! empty($paciente->email)) {
            $senhaTemporaria = Str::password(12);
            $paciente->update([
                'senha' => $senhaTemporaria,
                'first_login' => true,
            ]);

            $paciente->tokens()->delete();

            Mail::to($paciente->email)->queue(new SenhaTemporariaPaciente(
                email: $paciente->email,
                senhaTemporaria: $senhaTemporaria,
            ));

            HistoricoAcao::registrar(
                'recuperar_senha',
                "Recuperação de senha solicitada para a paciente {$paciente->email}",
                'paciente',
                $paciente->id_paciente,
                ['email' => $paciente->email],
                null
            );
        }

        return response()->json([
            'message' => 'Se o cadastro existir em nosso sistema, uma nova senha temporária foi enviada para o e-mail cadastrado.',
        ]);
    }
}
