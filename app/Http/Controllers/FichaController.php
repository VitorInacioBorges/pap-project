<?php

namespace App\Http\Controllers;

use App\Models\Anamnese;
use App\Models\HistoricoAcao;
use App\Models\Paciente;
use App\Support\CamposAnamnese;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FichaController extends Controller
{
    public function show(int $id): JsonResponse
    {
        $ficha = Anamnese::query()
            ->with([
                'paciente' => fn ($q) => $q->withTrashed()->with('dadosPessoais'),
                'usuario:id_usuario,nome,alias',
            ])
            ->find($id);

        if (! $ficha) {
            return response()->json(['message' => 'Ficha não encontrada.'], 404);
        }

        return response()->json($ficha);
    }

    public function index(Paciente $paciente): JsonResponse
    {
        return response()->json($paciente->fichas()
            ->with('usuario:id_usuario,nome,alias')
            ->orderByDesc('data_atendimento')
            ->orderByDesc('id')
            ->paginate(15));
    }

    public function store(Request $request, Paciente $paciente): JsonResponse
    {
        $dados = $request->validate([
            'data_atendimento' => ['required', 'date_format:Y-m-d\TH:i:s.v\Z'],
            'observacoes' => ['nullable', 'string', 'max:10000'],
            ...CamposAnamnese::regras(),
        ]);

        $ficha = $paciente->fichas()->create([
            ...$dados,
            'data_atendimento' => $request->date('data_atendimento')->utc(),
            'usuario_id' => $request->user()->getKey(),
        ]);

        $usuarioNome = $request->user()->nome ?? $request->user()->alias;
        $nomePaciente = $paciente->dadosPessoais?->nome ?? $paciente->email;

        HistoricoAcao::registrar(
            'criar_ficha',
            "{$usuarioNome} cadastrou a Ficha #{$ficha->id} para a paciente {$nomePaciente} (CPF {$paciente->cpf})",
            'ficha',
            $ficha->id,
            [
                'ficha_id' => $ficha->id,
                'paciente_id' => $paciente->id_paciente,
                'paciente_nome' => $nomePaciente,
                'paciente_cpf' => $paciente->cpf,
            ],
            $request->user()
        );

        return response()->json($ficha->load('usuario:id_usuario,nome,alias'), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $ficha = Anamnese::findOrFail($id);
        $dados = $request->validate([
            'data_atendimento' => ['sometimes', 'date_format:Y-m-d\TH:i:s.v\Z'],
            'observacoes' => ['nullable', 'string', 'max:10000'],
            ...CamposAnamnese::regras(),
        ]);

        if (isset($dados['data_atendimento'])) {
            $dados['data_atendimento'] = $request->date('data_atendimento')->utc();
        }

        $ficha->update($dados);

        $paciente = $ficha->paciente()->withTrashed()->first();
        $nomePaciente = $paciente?->dadosPessoais?->nome ?? $paciente?->email ?? 'Paciente';
        $usuarioNome = $request->user()->nome ?? $request->user()->alias;

        HistoricoAcao::registrar(
            'editar_ficha',
            "{$usuarioNome} editou a Ficha #{$ficha->id} da paciente {$nomePaciente}",
            'ficha',
            $ficha->id,
            [
                'ficha_id' => $ficha->id,
                'paciente_id' => $ficha->paciente_id,
                'paciente_nome' => $nomePaciente,
            ],
            $request->user()
        );

        return response()->json($ficha->fresh(['usuario:id_usuario,nome,alias']));
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $ficha = Anamnese::findOrFail($id);
        $paciente = $ficha->paciente()->withTrashed()->first();
        $nomePaciente = $paciente?->dadosPessoais?->nome ?? $paciente?->email ?? 'Paciente';
        $usuarioNome = $request->user()->nome ?? $request->user()->alias;

        $ficha->delete();

        HistoricoAcao::registrar(
            'excluir_ficha',
            "{$usuarioNome} excluiu/desativou a Ficha #{$ficha->id} da paciente {$nomePaciente}",
            'ficha',
            $ficha->id,
            [
                'ficha_id' => $ficha->id,
                'paciente_id' => $ficha->paciente_id,
                'paciente_nome' => $nomePaciente,
            ],
            $request->user()
        );

        return response()->json(['message' => 'Ficha excluída com sucesso.']);
    }
}
