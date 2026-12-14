<?php

namespace App\Http\Controllers;

use App\Models\CadernoErro;
use App\Models\Banca;
use App\Models\DominioBanca;
use App\Models\DominioMateria;
use App\Models\GradeEstudo;
use App\Models\HistoricoResposta;
use App\Models\Materia;
use App\Models\MetaAprovacao;
use App\Models\ProgressoQuestao;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;

class DashboardController extends Controller
{
    public function index()
    {
        $estatisticas = $this->obterEstatisticasGerais();
        $dominiosBanca = DominioBanca::query()
            ->with(['banca' => fn($query) => $query->withCount('questoes')])
            ->where('user_id', Auth::id())
            ->get();

        foreach ($dominiosBanca as $dominio) {
            $totalQuestoes = $dominio->banca?->questoes_count ?? 0;

            if ($dominio->total_questoes_banca !== $totalQuestoes) {
                $dominio->update(['total_questoes_banca' => $totalQuestoes]);
            }
        }

        $dominiosMateria = DominioMateria::query()
            ->with(['materia' => fn($query) => $query->withCount('questoes')])
            ->where('user_id', Auth::id())
            ->get();

        foreach ($dominiosMateria as $dominio) {
            $totalQuestoes = $dominio->materia?->questoes_count ?? 0;

            if ($dominio->total_questoes_materia !== $totalQuestoes) {
                $dominio->update(['total_questoes_materia' => $totalQuestoes]);
            }
        }

        $bancas = Banca::withCount('questoes')->orderBy('nome')->get();
        $bancasAcompanhadasIds = $dominiosBanca->pluck('banca_id')->all();
        $todasBancasAcompanhadas = $bancas->isEmpty()
            || $bancas->every(fn($banca) => in_array($banca->id, $bancasAcompanhadasIds));
        $erros = session()->get('errors');
        $errosBancas = collect($erros?->getBag('default')->getMessages() ?? [])
            ->filter(fn($mensagens, $campo) => $campo === 'bancas' || str_starts_with($campo, 'bancas.'))
            ->flatten()
            ->values();
        $materiasDominio = Materia::withCount('questoes')->orderBy('nome')->get();
        $materiasAcompanhadasIds = $dominiosMateria->pluck('materia_id')->all();
        $todasMateriasAcompanhadas = $materiasDominio->isEmpty()
            || $materiasDominio->every(fn($materia) => in_array($materia->id, $materiasAcompanhadasIds));
        $errosMaterias = collect($erros?->getBag('default')->getMessages() ?? [])
            ->filter(fn($mensagens, $campo) => $campo === 'materias' || str_starts_with($campo, 'materias.'))
            ->flatten()
            ->values();

        $statusCounts = CadernoErro::where('user_id', Auth::id())
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $classificacao = CadernoErro::where('user_id', Auth::id())
            ->selectRaw("
        CASE
            WHEN foi_chute = 1 THEN 'chute'
            WHEN erro_distraido = 1 THEN 'distracao'
            WHEN motivo_erro IS NOT NULL AND motivo_erro <> '' THEN 'motivo_livre'
            ELSE 'nao_classificado'
        END as tipo,
        COUNT(*) as total
    ")
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        $errosPorDia = CadernoErro::where('user_id', Auth::id())
            ->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(created_at) as data, status, COUNT(*) as total')
            ->groupBy('data', 'status')
            ->get()
            ->groupBy('data')
            ->map(fn($g) => $g->pluck('total', 'status'));

        $errosPorMateria = CadernoErro::query()
            ->where('caderno_erros.user_id', Auth::id())
            ->join('questoes', 'questoes.id', '=', 'caderno_erros.questao_id')
            ->join('materias', 'materias.id', '=', 'questoes.materia_id')
            ->selectRaw('materias.nome, COUNT(*) as total')
            ->groupBy('materias.id', 'materias.nome')
            ->orderByDesc('total')
            ->limit(5)
            ->pluck('total', 'nome');

        return view('dashboard.index', [
            ...$estatisticas,
            'streak' => $this->calcularSequenciaDeEstudos(),
            ...$this->obterUltimaAtividade(),
            'nivel' => $this->obterNivel($estatisticas['total']),
            'materias' => $this->obterMateriasComEstatisticas(),
            ...$this->obterDadosGrafico(),
            'sugestaoHoje' => $this->getSugestaoDeHoje(),
            'metaAtiva' => $this->obterMetaAtiva(),
            'dominiosBanca' => $dominiosBanca,
            'bancas' => $bancas,
            'bancasAcompanhadasIds' => $bancasAcompanhadasIds,
            'todasBancasAcompanhadas' => $todasBancasAcompanhadas,
            'errosBancas' => $errosBancas,
            'abrirModalDominioBanca' => $errosBancas->isNotEmpty(),
            'dominiosMateria' => $dominiosMateria,
            'materiasDominio' => $materiasDominio,
            'materiasAcompanhadasIds' => $materiasAcompanhadasIds,
            'todasMateriasAcompanhadas' => $todasMateriasAcompanhadas,
            'errosMaterias' => $errosMaterias,
            'abrirModalDominioMateria' => $errosMaterias->isNotEmpty(),
            'statusCounts' => $statusCounts,
            'classificacao' => $classificacao,
            'errosPorDia' => $errosPorDia,
            'errosPorMateria' => $errosPorMateria,
        ]);
    }

    private function obterEstatisticasGerais(): array
    {
        $total = HistoricoResposta::count();
        $acertos = HistoricoResposta::where('acertou', true)->count();
        $erros = HistoricoResposta::where('acertou', false)->count();

        return [
            'total' => $total,
            'acertos' => $acertos,
            'erros' => $erros,
            'percentual' => $total > 0 ? round(($acertos / $total) * 100) : 0,
        ];
    }

    private function calcularSequenciaDeEstudos(): int
    {
        $diasRespondidos = HistoricoResposta::selectRaw('DATE(respondido_em) as dia')
            ->distinct()
            ->orderByDesc('dia')
            ->pluck('dia')
            ->toArray();

        if (empty($diasRespondidos)) {
            return 0;
        }

        $hoje = Carbon::today()->toDateString();
        $ontem = Carbon::yesterday()->toDateString();

        if ($diasRespondidos[0] !== $hoje && $diasRespondidos[0] !== $ontem) {
            return 0;
        }

        $streak = 0;
        $esperado = $diasRespondidos[0];

        foreach ($diasRespondidos as $dia) {
            if ($dia !== $esperado) {
                break;
            }

            $streak++;
            $esperado = Carbon::parse($dia)->subDay()->toDateString();
        }

        return $streak;
    }

    private function obterUltimaAtividade(): array
    {
        $ultimaRespondidaEm = HistoricoResposta::latest('respondido_em')
            ->value('respondido_em');

        if (!$ultimaRespondidaEm) {
            return [
                'diasSemResponder' => null,
                'ultimaRespostaLabel' => 'Nunca',
            ];
        }

        $ultima = Carbon::parse($ultimaRespondidaEm);
        $diasSemResponder = (int) $ultima->diffInDays(now());

        $ultimaRespostaLabel = match (true) {
            $diasSemResponder === 0 => 'Hoje',
            $diasSemResponder === 1 => 'Ontem',
            default => "Há {$diasSemResponder} dias",
        };

        return [
            'diasSemResponder' => $diasSemResponder,
            'ultimaRespostaLabel' => $ultimaRespostaLabel,
        ];
    }

    private function obterNivel(int $total): array
    {
        return match (true) {
            $total === 0 => ['titulo' => 'Novato', 'proximo' => 'Iniciante', 'meta' => 10],
            $total < 10 => ['titulo' => 'Iniciante', 'proximo' => 'Estudioso', 'meta' => 50],
            $total < 50 => ['titulo' => 'Estudioso', 'proximo' => 'Dedicado', 'meta' => 200],
            $total < 200 => ['titulo' => 'Dedicado', 'proximo' => 'Avançado', 'meta' => 500],
            $total < 500 => ['titulo' => 'Avançado', 'proximo' => 'Expert', 'meta' => 1000],
            default => ['titulo' => 'Expert', 'proximo' => null, 'meta' => null],
        };
    }

    private function obterMateriasComEstatisticas()
    {
        $materias = Materia::withCount('questoes as total_questoes')->get();

        $estatisticasPorMateria = DB::table('historico_respostas as hr')
            ->join('questoes as q', 'q.id', '=', 'hr.questao_id')
            ->select(
                'q.materia_id',
                DB::raw('COUNT(hr.id) as total_tentativas'),
                DB::raw('COUNT(DISTINCT hr.questao_id) as questoes_respondidas'),
                DB::raw('SUM(hr.acertou) as total_acertos')
            )
            ->groupBy('q.materia_id')
            ->get()
            ->keyBy('materia_id');

        $materias->each(function ($materia) use ($estatisticasPorMateria) {
            $stats = $estatisticasPorMateria->get($materia->id);

            $materia->questoes_respondidas = $stats?->questoes_respondidas ?? 0;
            $materia->total_tentativas = $stats?->total_tentativas ?? 0;
            $materia->total_acertos = $stats?->total_acertos ?? 0;
            $materia->percentual_progresso = $materia->total_questoes > 0
                ? round(($materia->questoes_respondidas / $materia->total_questoes) * 100)
                : 0;
            $materia->percentual_acertos = $materia->total_tentativas > 0
                ? round(($materia->total_acertos / $materia->total_tentativas) * 100)
                : 0;
        });

        return $materias;
    }

    private function obterDadosGrafico(): array
    {
        $graficoDados = DB::table('historico_respostas as hr')
            ->select(
                DB::raw('DATE(hr.respondido_em) as data'),
                DB::raw('SUM(CASE WHEN hr.acertou = 1 THEN 1 ELSE 0 END) as acertos'),
                DB::raw('SUM(CASE WHEN hr.acertou = 0 THEN 1 ELSE 0 END) as erros'),
                DB::raw('COUNT(*) as total')
            )
            ->where('hr.respondido_em', '>=', now()->subDays(14))
            ->groupBy('data')
            ->orderBy('data', 'asc')
            ->get();

        $datas = [];
        $acertosData = [];
        $errosData = [];

        for ($i = 13; $i >= 0; $i--) {
            $data = now()->subDays($i)->format('Y-m-d');
            $datas[] = $data;

            $registro = $graficoDados->firstWhere('data', $data);

            if ($registro) {
                $acertosData[] = (int) $registro->acertos;
                $errosData[] = (int) $registro->erros;
            } else {
                $acertosData[] = 0;
                $errosData[] = 0;
            }
        }

        $datasFormatadas = array_map(function ($data) {
            return Carbon::parse($data)->format('d/m');
        }, $datas);

        return [
            'datasFormatadas' => $datasFormatadas,
            'acertosData' => $acertosData,
            'errosData' => $errosData,
        ];
    }

    private function obterMetaAtiva(): ?MetaAprovacao
    {
        return MetaAprovacao::with('cargo', 'banca', 'filtroSalvo')
            ->where('user_id', Auth::id())
            ->first();
    }

    public function desempenhoPorMateria()
    {
        $materiasData = $this->obterDesempenhoPorMateria((int) Auth::id());

        return view('dashboard.desempenho', compact('materiasData'));
    }

    public function exportarDesempenhoPorMateria()
    {
        $materiasData = $this->obterDesempenhoPorMateria((int) Auth::id());
        $totalRespondidas = (int) $materiasData->sum('total_respondidas');
        $totalAcertos = (int) $materiasData->sum('total_acertos');
        $totalErros = (int) $materiasData->sum('total_erros');

        $payload = [
            'formato' => [
                'versao' => '1.0',
                'tipo' => 'desempenho_por_materia_e_assunto',
                'descricao' => 'Métricas de estudo estruturadas para avaliação por ferramentas de inteligência artificial.',
            ],
            'gerado_em' => now()->toIso8601String(),
            'metodologia' => [
                'escopo' => 'Todo o histórico de respostas do usuário autenticado até o momento da exportação.',
                'respostas' => 'Cada registro do histórico é contabilizado como uma resposta, inclusive novas tentativas da mesma questão.',
                'aproveitamento_percentual' => 'Total de acertos dividido pelo total de respostas, multiplicado por 100.',
            ],
            'resumo_geral' => [
                'materias_com_respostas' => $materiasData->count(),
                'total_respondidas' => $totalRespondidas,
                'total_acertos' => $totalAcertos,
                'total_erros' => $totalErros,
                'aproveitamento_percentual' => $totalRespondidas > 0
                    ? round(($totalAcertos / $totalRespondidas) * 100, 2)
                    : 0,
            ],
            'materias' => $materiasData->map(fn(array $materia) => [
                'nome' => $materia['nome'],
                'tipo' => $materia['tipo'],
                'total_respondidas' => $materia['total_respondidas'],
                'total_acertos' => $materia['total_acertos'],
                'total_erros' => $materia['total_erros'],
                'aproveitamento_percentual' => $materia['aproveitamento'],
                'assuntos' => $materia['assuntos']->map(fn(array $assunto) => [
                    'nome' => $assunto['nome'],
                    'total_questoes_disponiveis' => $assunto['total_questoes'],
                    'respondidas' => $assunto['respondidas'],
                    'acertos' => $assunto['acertos'],
                    'erros' => $assunto['erros'],
                    'aproveitamento_percentual' => $assunto['aproveitamento'],
                ])->values()->all(),
            ])->values()->all(),
        ];

        $nomeArquivo = 'desempenho-materia-' . now()->format('Y-m-d') . '.json';

        return Response::make(
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            200,
            [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $nomeArquivo . '"',
            ]
        );
    }

    private function obterDesempenhoPorMateria(int $userId): Collection
    {
        $estatisticasPorAssunto = DB::table('historico_respostas as hr')
            ->join('questoes as q', 'q.id', '=', 'hr.questao_id')
            ->where('hr.user_id', $userId)
            ->whereNotNull('q.assunto_id')
            ->groupBy('q.assunto_id')
            ->select(
                'q.assunto_id',
                DB::raw('COUNT(hr.id) as respondidas'),
                DB::raw('SUM(CASE WHEN hr.acertou = 1 THEN 1 ELSE 0 END) as acertos'),
                DB::raw('SUM(CASE WHEN hr.acertou = 0 THEN 1 ELSE 0 END) as erros')
            )
            ->get()
            ->keyBy('assunto_id');

        $materiasData = Materia::with([
            'assuntos' => fn($query) => $query->withCount('questoes'),
        ])->get()->map(function ($materia) use ($estatisticasPorAssunto) {
            $materiaTotalRespondidas = 0;
            $materiaTotalAcertos = 0;
            $materiaTotalErros = 0;

            $assuntosData = $materia->assuntos->map(function ($assunto) use ($estatisticasPorAssunto, &$materiaTotalRespondidas, &$materiaTotalAcertos, &$materiaTotalErros) {
                $stats = $estatisticasPorAssunto->get($assunto->id);
                $respondidas = (int) ($stats->respondidas ?? 0);
                $acertos = (int) ($stats->acertos ?? 0);
                $erros = (int) ($stats->erros ?? 0);
                $totalQuestoes = (int) $assunto->questoes_count;

                $aproveitamento = $respondidas > 0 ? round(($acertos / $respondidas) * 100) : 0;

                $materiaTotalRespondidas += $respondidas;
                $materiaTotalAcertos += $acertos;
                $materiaTotalErros += $erros;

                return [
                    'nome' => $assunto->nome,
                    'total_questoes' => $totalQuestoes,
                    'respondidas' => $respondidas,
                    'acertos' => $acertos,
                    'erros' => $erros,
                    'aproveitamento' => $aproveitamento,
                ];
            });

            $materiaAproveitamento = $materiaTotalRespondidas > 0 ? round(($materiaTotalAcertos / $materiaTotalRespondidas) * 100) : 0;

            return [
                'id' => $materia->id,
                'nome' => $materia->nome,
                'tipo' => $materia->tipo,
                'total_respondidas' => $materiaTotalRespondidas,
                'total_acertos' => $materiaTotalAcertos,
                'total_erros' => $materiaTotalErros,
                'aproveitamento' => $materiaAproveitamento,
                'assuntos' => $assuntosData->filter(fn($a) => $a['respondidas'] > 0)->values(),
            ];
        });

        // Filtra apenas matérias que possuem pelo menos uma questão respondida
        return $materiasData->filter(fn($materia) => $materia['total_respondidas'] > 0)->values();
    }

    public function resetar()
    {
        $userId = Auth::id();

        HistoricoResposta::where('user_id', $userId)->delete();
        CadernoErro::where('user_id', $userId)->delete();
        ProgressoQuestao::where('user_id', $userId)->delete();
        DominioBanca::where('user_id', $userId)->update([
            'qtd_erros' => 0,
            'qtd_acertos' => 0,
        ]);
        DominioMateria::where('user_id', $userId)->update([
            'qtd_erros' => 0,
            'qtd_acertos' => 0,
        ]);

        MetaAprovacao::where('user_id', $userId)->update([
            'porcentagem' => 0,
            'rank'        => 'ruim'
        ]);

        return redirect()->back()->with('success', 'Suas estatísticas, domínio das bancas e matérias, Caderno de Erros, Curva de Aprendizagem e o progresso da sua Meta foram zerados com sucesso.');
    }

    public function getSugestaoDeHoje()
    {
        $userId = Auth::id();

        if (!$userId) {
            return null;
        }

        $meta = MetaAprovacao::where('user_id', $userId)->first();

        if (!$meta) {
            return $this->sugestaoInteligente($userId);
        }

        $questoesDaMeta = DB::table('questoes')
            ->whereNotNull('materia_id')
            ->when($meta->banca_id !== null, fn($query) => $query->where('banca_id', $meta->banca_id))
            ->when($meta->banca_id === null && $meta->cargo_id !== null, fn($query) => $query->where('cargo_id', $meta->cargo_id))
            ->when(! empty($meta->anos), fn($query) => $query->whereIn('ano_id', $meta->anos));

        if ($meta->cargo_id === null && $meta->banca_id === null) {
            return null;
        }

        $materiasIds = $questoesDaMeta->distinct()->pluck('materia_id')->all();

        if (empty($materiasIds)) {
            return null;
        }

        return $this->sugestaoInteligente(
            $userId,
            $materiasIds,
            $meta->cargo_id,
            $meta->banca_id,
            $meta->anos
        );
    }

    private function sugestaoInteligente(
        int $userId,
        ?array $materiasIds = null,
        ?int $cargoId = null,
        ?int $bancaId = null,
        ?array $anosIds = null
    ) {
        $hoje = now('America/Sao_Paulo');

        // Normaliza os IDs para manter o cache consistente.
        if ($materiasIds !== null) {
            $materiasIds = array_values(
                array_unique(array_map('intval', $materiasIds))
            );

            sort($materiasIds);

            if (empty($materiasIds)) {
                return null;
            }
        }

        if ($anosIds !== null) {
            $anosIds = array_values(array_unique(array_map('intval', $anosIds)));
            sort($anosIds);
        }

        // Se a meta mudar, o cache também será diferente.
        $escopo = $materiasIds === null
            ? 'todas'
            : 'meta_' . md5(json_encode([
                'materias' => $materiasIds,
                'cargo' => $cargoId,
                'banca' => $bancaId,
                'anos' => $anosIds,
            ]));

        $cacheKey = "sugestao_estudo_{$userId}_"
            . $hoje->format('Y-m-d')
            . "_{$escopo}";

        $materiaId = Cache::remember(
            $cacheKey,
            $hoje->copy()->endOfDay(),
            function () use ($userId, $materiasIds, $cargoId, $bancaId, $anosIds) {

                // Busca somente as matérias permitidas.
                $query = Materia::query();

                if ($materiasIds !== null) {
                    $query->whereIn('id', $materiasIds);
                }

                $todasMaterias = $query->get();

                if ($todasMaterias->isEmpty()) {
                    return null;
                }

                $idsPermitidos = $todasMaterias
                    ->pluck('id')
                    ->all();

                // REGRA 1:
                // Identifica as matérias que o usuário já respondeu.
                $materiasRespondidasQuery = HistoricoResposta::query()
                    ->join(
                        'questoes',
                        'historico_respostas.questao_id',
                        '=',
                        'questoes.id'
                    )
                    ->where('historico_respostas.user_id', $userId)
                    ->whereIn('questoes.materia_id', $idsPermitidos);

                if ($cargoId !== null) {
                    $materiasRespondidasQuery->where('questoes.cargo_id', $cargoId);
                }

                if ($bancaId !== null) {
                    $materiasRespondidasQuery->where('questoes.banca_id', $bancaId);
                }

                if ($anosIds !== null && $anosIds !== []) {
                    $materiasRespondidasQuery->whereIn('questoes.ano_id', $anosIds);
                }

                $materiasRespondidasIds = $materiasRespondidasQuery
                    ->distinct()
                    ->pluck('questoes.materia_id')
                    ->all();

                // REGRA 2:
                // Prioriza matérias que ainda não foram respondidas.
                $materiasNaoRespondidas = $todasMaterias
                    ->whereNotIn('id', $materiasRespondidasIds);

                if ($materiasNaoRespondidas->isNotEmpty()) {
                    return $materiasNaoRespondidas->random()->id;
                }

                // REGRA 3:
                // Todas as matérias já foram respondidas.
                // Identifica a matéria com menor aproveitamento.
                $statsQuery = DB::table('historico_respostas as hr')
                    ->join(
                        'questoes as q',
                        'hr.questao_id',
                        '=',
                        'q.id'
                    )
                    ->where('hr.user_id', $userId)
                    ->whereIn('q.materia_id', $idsPermitidos);

                if ($cargoId !== null) {
                    $statsQuery->where('q.cargo_id', $cargoId);
                }

                if ($bancaId !== null) {
                    $statsQuery->where('q.banca_id', $bancaId);
                }

                if ($anosIds !== null && $anosIds !== []) {
                    $statsQuery->whereIn('q.ano_id', $anosIds);
                }

                $stats = $statsQuery
                    ->select(
                        'q.materia_id',
                        DB::raw(
                            'SUM(CASE WHEN hr.acertou = 1 THEN 1 ELSE 0 END) as total_acertos'
                        ),
                        DB::raw('COUNT(*) as total_tentativas')
                    )
                    ->groupBy('q.materia_id')
                    ->get();

                $materiaPiorDesempenhoId = null;
                $menorTaxa = 101;

                foreach ($stats as $stat) {
                    if ($stat->total_tentativas <= 0) {
                        continue;
                    }

                    $taxa = (
                        $stat->total_acertos /
                        $stat->total_tentativas
                    ) * 100;

                    if ($taxa < $menorTaxa) {
                        $menorTaxa = $taxa;
                        $materiaPiorDesempenhoId = $stat->materia_id;
                    }
                }

                return $materiaPiorDesempenhoId
                    ?? $todasMaterias->random()->id;
            }
        );

        return $materiaId
            ? Materia::find($materiaId)
            : null;
    }
}
