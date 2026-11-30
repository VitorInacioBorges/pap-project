<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoricoAcao extends Model
{
    use HasFactory;

    protected $table = 'historico_acoes';

    protected $fillable = [
        'usuario_id',
        'acao',
        'descricao',
        'entidade_tipo',
        'entidade_id',
        'detalhes',
        'ip',
    ];

    protected function casts(): array
    {
        return [
            'detalhes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id')->withTrashed();
    }

    /**
     * Registra uma nova entrada no histórico de ações do sistema.
     *
     * @param  array<string, mixed>  $detalhes
     */
    public static function registrar(
        string $acao,
        string $descricao,
        ?string $entidadeTipo = null,
        mixed $entidadeId = null,
        array $detalhes = [],
        ?User $usuario = null
    ): self {
        $user = $usuario ?? auth()->user();

        return self::create([
            'usuario_id' => $user?->getKey(),
            'acao' => $acao,
            'descricao' => $descricao,
            'entidade_tipo' => $entidadeTipo,
            'entidade_id' => $entidadeId !== null ? (string) $entidadeId : null,
            'detalhes' => $detalhes,
            'ip' => request()?->ip(),
        ]);
    }
}
