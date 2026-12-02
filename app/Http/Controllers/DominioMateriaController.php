<?php

namespace App\Http\Controllers;

use App\Models\DominioMateria;
use App\Models\HistoricoResposta;
use App\Models\Materia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DominioMateriaController extends Controller
{
    public function store(Request $request)
    {
        $dados = $request->validate([
            'materias' => ['required', 'array', 'min:1'],
            'materias.*' => ['required', 'integer', 'distinct', 'exists:materias,id'],
        ]);

        $userId = Auth::id();
        $materias = Materia::query()
            ->withCount('questoes')
            ->whereIn('id', $dados['materias'])
            ->get();

        $estatisticas = HistoricoResposta::query()
            ->join('questoes', 'questoes.id', '=', 'historico_respostas.questao_id')
            ->where('historico_respostas.user_id', $userId)
            ->whereIn('questoes.materia_id', $materias->pluck('id'))
            ->select('questoes.materia_id')
            ->selectRaw('SUM(CASE WHEN historico_respostas.acertou = 1 THEN 1 ELSE 0 END) AS qtd_acertos')
            ->selectRaw('SUM(CASE WHEN historico_respostas.acertou = 0 THEN 1 ELSE 0 END) AS qtd_erros')
            ->groupBy('questoes.materia_id')
            ->get()
            ->keyBy('materia_id');

        $novasMaterias = 0;

        DB::transaction(function () use ($materias, $estatisticas, $userId, &$novasMaterias) {
            foreach ($materias as $materia) {
                $stats = $estatisticas->get($materia->id);
                $dominio = DominioMateria::firstOrCreate(
                    [
                        'user_id' => $userId,
                        'materia_id' => $materia->id,
                    ],
                    [
                        'qtd_acertos' => (int) ($stats->qtd_acertos ?? 0),
                        'qtd_erros' => (int) ($stats->qtd_erros ?? 0),
                        'total_questoes_materia' => $materia->questoes_count,
                    ]
                );

                if ($dominio->wasRecentlyCreated) {
                    $novasMaterias++;
                }
            }
        });

        $mensagem = $novasMaterias > 0
            ? 'Matérias adicionadas ao acompanhamento.'
            : 'As matérias selecionadas já estavam sendo acompanhadas.';

        return redirect()->route('dashboard')->with('success', $mensagem);
    }

    public function destroy(DominioMateria $dominioMateria)
    {
        abort_if($dominioMateria->user_id !== Auth::id(), 403);

        $dominioMateria->delete();

        return redirect()->back()->with('success', 'Domínio da matéria excluído com sucesso!');
    }
}
