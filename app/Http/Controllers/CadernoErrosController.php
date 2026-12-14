<?php

namespace App\Http\Controllers;

use App\Models\CadernoErro;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CadernoErrosController extends Controller
{
    public function index(Request $request)
    {
        $fusoHorario = 'America/Sao_Paulo';
        $hoje = now($fusoHorario)->toDateString();
        $filtros = [
            'status' => $request->query('status') ?? 'todos',
            'data_inicio' => $request->query('data_inicio') ?? $hoje,
            'data_fim' => $request->query('data_fim') ?? $hoje,
        ];

        $validador = Validator::make($filtros, [
            'status' => ['string', Rule::in(['todos', 'pendente', 'superado'])],
            'data_inicio' => ['date_format:Y-m-d'],
            'data_fim' => ['date_format:Y-m-d'],
        ], [
            'status.*' => 'Selecione um status válido.',
            'data_inicio.date_format' => 'Informe uma data de início válida.',
            'data_fim.date_format' => 'Informe uma data de fim válida.',
        ]);

        $validador->after(function ($validador) use ($filtros) {
            if ($validador->errors()->isEmpty() && $filtros['data_fim'] < $filtros['data_inicio']) {
                $validador->errors()->add('data_fim', 'A data de fim deve ser igual ou posterior à data de início.');
            }
        });

        $erros = null;

        if ($validador->passes()) {
            $fusoArmazenamento = config('app.timezone');
            $inicio = CarbonImmutable::parse($filtros['data_inicio'], $fusoHorario)->setTimezone($fusoArmazenamento);
            $fimExclusivo = CarbonImmutable::parse($filtros['data_fim'], $fusoHorario)->addDay()->setTimezone($fusoArmazenamento);

            $erros = CadernoErro::with([
                'questao.materia',
                'questao.assunto',
                'questao.cargo.orgao',
                'questao.ano',
                'questao.banca',
                'questao.textoComplementar',
                'alternativa',
            ])
                ->where('user_id', Auth::id())
                ->where('created_at', '>=', $inicio)
                ->where('created_at', '<', $fimExclusivo)
                ->when($filtros['status'] !== 'todos', fn($query) => $query->where('status', $filtros['status']))
                ->latest()
                ->orderByDesc('id')
                ->paginate(15)
                ->appends($filtros);
        }

        $errosFiltros = $validador->errors();

        $diasPendentes = CadernoErro::query()
            ->where('user_id', Auth::id())
            ->where('status', 'pendente')
            ->get(['created_at'])
            ->groupBy(fn($erro) => $erro->created_at->copy()->setTimezone($fusoHorario)->toDateString())
            ->map(fn($grupo) => $grupo->count())
            ->sortKeysDesc()
            ->take(30);

        return response()->view(
            'caderno_erros.index',
            compact('erros', 'filtros', 'errosFiltros', 'fusoHorario', 'diasPendentes'),
            $errosFiltros->isEmpty() ? 200 : 422,
        );
    }

    public function updateComoResolver(Request $request, CadernoErro $erro)
    {
        if ($erro->user_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'como_resolver' => ['nullable', 'string', 'max:2000'],
        ]);

        $erro->update([
            'como_resolver' => $request->input('como_resolver'),
            'status' => 'superado',
        ]);

        return back()->with('success', 'Anotação salva. Questão marcada como superada.');
    }
}
