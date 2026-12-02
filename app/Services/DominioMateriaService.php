<?php

namespace App\Services;

use App\Models\DominioMateria;
use App\Models\Questao;

class DominioMateriaService
{
    public function registrarResposta(int $userId, Questao $questao, bool $acertou): void
    {
        if (! $questao->materia_id) {
            return;
        }

        $dominio = DominioMateria::query()
            ->where('user_id', $userId)
            ->where('materia_id', $questao->materia_id);

        if (! $dominio->exists()) {
            return;
        }

        $coluna = $acertou ? 'qtd_acertos' : 'qtd_erros';
        $totalQuestoes = Questao::where('materia_id', $questao->materia_id)->count();

        $dominio->increment($coluna, 1, [
            'total_questoes_materia' => $totalQuestoes,
        ]);
    }
}
