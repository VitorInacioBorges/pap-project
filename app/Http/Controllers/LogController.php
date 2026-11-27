<?php

namespace App\Http\Controllers;

use App\Models\HistoricoAcao;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = HistoricoAcao::query()
            ->with('usuario:id_usuario,nome,alias,cargo')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($request->filled('acao')) {
            $query->where('acao', $request->query('acao'));
        }

        if ($request->filled('busca')) {
            $busca = $request->query('busca');
            $query->where(function ($q) use ($busca) {
                $q->where('descricao', 'like', "%{$busca}%")
                    ->orWhereHas('usuario', function ($uq) use ($busca) {
                        $uq->where('nome', 'like', "%{$busca}%")
                            ->orWhere('alias', 'like', "%{$busca}%");
                    });
            });
        }

        return response()->json($query->paginate(25));
    }
}
