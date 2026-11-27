<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('historico_acoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->nullable()->constrained('users', 'id_usuario')->nullOnDelete();
            $table->string('acao', 50);
            $table->text('descricao');
            $table->string('entidade_tipo', 50)->nullable();
            $table->string('entidade_id', 50)->nullable();
            $table->json('detalhes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['created_at']);
            $table->index(['acao']);
            $table->index(['usuario_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historico_acoes');
    }
};
