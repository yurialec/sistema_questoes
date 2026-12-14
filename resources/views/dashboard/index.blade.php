@extends('layouts.app')

@section('title', 'Dashboard')

@push('styles')
<style>
    .dashboard-chart {
        position: relative;
        width: 100%;
        min-width: 0;
    }

    .dashboard-chart canvas {
        display: block;
        max-width: 100%;
    }

    .dashboard-chart--overview { height: 150px; }
    .dashboard-chart--daily { height: 190px; }
    .dashboard-chart--status { height: 145px; }
    .dashboard-chart--errors-daily { height: 180px; }
    .dashboard-chart--classification { height: 165px; }
    .dashboard-chart--subject { height: 200px; }

    @media (max-width: 575.98px) {
        .dashboard-chart--daily,
        .dashboard-chart--errors-daily { height: 165px; }
        .dashboard-chart--subject { height: 180px; }
    }
</style>
@endpush

@section('content')

<div class="container-xxl px-0 px-sm-2">
    <header class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
        <div>
            <p class="text-primary fw-semibold text-uppercase small mb-1">
                <i class="fa-solid fa-gauge-high me-2" aria-hidden="true"></i>Painel de estudos
            </p>
            <h1 class="h2 fw-bold mb-1">Olá, {{ auth()->user()->name }}</h1>
            <p class="text-body-secondary mb-0">Acompanhe seu desempenho e organize os próximos passos da sua preparação.</p>
        </div>
        <a href="{{ route('responder') }}" class="btn btn-primary align-self-md-center">
            <i class="fa-solid fa-pen-to-square me-2" aria-hidden="true"></i>Resolver questões
        </a>
    </header>

    @foreach(['success', 'error'] as $tipo)
    @if(session($tipo))
    <div class="alert alert-{{ $tipo === 'error' ? 'danger' : 'success' }} alert-dismissible fade show" role="alert">
        {{ session($tipo) }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
    </div>
    @endif
    @endforeach

    @php
    $materiasComResposta = $materias->where('questoes_respondidas', '>', 0)->count();
    $aproveitamento = max(0, min(100, (float) $percentual));
    $nivelPct = 0;
    $nivelRestante = max(0, ($nivel['meta'] ?? 0) - $total);
    if (!empty($nivel['meta'])) {
        $nivelInicio = match($nivel['titulo']) {
            'Novato' => 0, 'Iniciante' => 10, 'Estudioso' => 50,
            'Dedicado' => 200, 'Avançado' => 500, default => 0,
        };
        $nivelProg = $nivel['meta'] - $nivelInicio;
        $nivelPct = $nivelProg > 0 ? max(0, min(100, round(($total - $nivelInicio) / $nivelProg * 100))) : 100;
    }
    $temDesempenhoDiario = collect($acertosData)->sum() + collect($errosData)->sum() > 0;
    @endphp

    <section class="row g-4 mb-4" aria-label="Plano de estudo">
        @if($sugestaoHoje)
        @php
        $filtrosEstudarAgora = ($metaAtiva && $metaAtiva->filtroSalvo) ? $metaAtiva->filtroSalvo->filtros : [];
        $filtrosEstudarAgora['materia_id'] = [$sugestaoHoje->id];
        @endphp
        <div class="col-12 col-xl-8">
            <article class="card h-100 bg-primary-subtle">
                <div class="card-body d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-4 p-4 p-lg-5">
                    <div>
                        <p class="text-primary fw-semibold text-uppercase small mb-2">
                            <i class="fa-solid fa-bullseye me-2" aria-hidden="true"></i>Seu próximo passo
                        </p>
                        <h2 class="h3 fw-bold text-break mb-2">{{ $sugestaoHoje->nome }}</h2>
                        <p class="text-body-secondary mb-0">
                            {{ $metaAtiva ? 'Sugestão dentro da sua meta ativa.' : 'Sugestão de estudo para hoje, com base na sua grade.' }}
                        </p>
                    </div>
                    <a href="{{ route('responder', $filtrosEstudarAgora) }}" class="btn btn-primary flex-shrink-0">
                        <i class="fa-solid fa-play me-2" aria-hidden="true"></i>Estudar agora
                    </a>
                </div>
            </article>
        </div>
        @endif
        <div class="col-12 {{ $sugestaoHoje ? 'col-xl-4' : '' }}">
            <article class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between gap-2 p-3 p-lg-4">
                    <h2 class="h5 fw-bold mb-0">
                        <i class="fa-solid fa-trophy text-warning me-2" aria-hidden="true"></i>Meta de aprovação
                    </h2>
                    @if($metaAtiva)
                    <form action="{{ route('metas-aprovacao.destroy') }}" method="POST" class="m-0" onsubmit="return confirm('Tem certeza que deseja excluir sua meta atual? Todo o progresso será perdido.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Excluir meta" title="Excluir meta">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                        </button>
                    </form>
                    @endif
                </div>
                <div class="card-body d-flex flex-column justify-content-center p-3 p-lg-4">
                    @if($metaAtiva)
                    @php
                    $rankConfig = [
                        'ruim' => ['texto' => 'Ruim', 'status' => 'Priorize os pontos que precisam de revisão.', 'barra' => 'bg-danger', 'badge' => 'text-bg-danger'],
                        'regular' => ['texto' => 'Regular', 'status' => 'Continue praticando para avançar.', 'barra' => 'bg-warning', 'badge' => 'text-bg-warning'],
                        'bom' => ['texto' => 'Bom', 'status' => 'Mantenha o ritmo de estudos.', 'barra' => 'bg-info', 'badge' => 'text-bg-info'],
                        'excelente' => ['texto' => 'Excelente', 'status' => 'Você está perto da meta.', 'barra' => 'bg-success', 'badge' => 'text-bg-success'],
                        'aprovado' => ['texto' => 'Aprovado', 'status' => 'Meta batida! Continue revisando.', 'barra' => 'bg-primary', 'badge' => 'text-bg-primary'],
                    ];
                    $config = $rankConfig[$metaAtiva->rank] ?? $rankConfig['ruim'];
                    $metaPct = max(0, min(100, (float) $metaAtiva->porcentagem));
                    $metaPorBanca = $metaAtiva->banca_id !== null;
                    $nomeAlvoMeta = $metaPorBanca ? $metaAtiva->banca?->nome : $metaAtiva->cargo?->nome;
                    @endphp
                    <small class="text-body-secondary">{{ $metaPorBanca ? 'Banca-alvo' : 'Cargo-alvo' }}</small>
                    <p class="fw-semibold text-break mb-3">{{ $nomeAlvoMeta }}</p>
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <strong class="fs-2 lh-1">{{ $metaAtiva->porcentagem }}%</strong>
                        <span class="badge {{ $config['badge'] }}">{{ $config['texto'] }}</span>
                    </div>
                    <div class="progress" role="progressbar" aria-label="Progresso da meta de aprovação" aria-valuenow="{{ $metaPct }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar {{ $config['barra'] }}" style="width: {{ $metaPct }}%"></div>
                    </div>
                    <small class="text-body-secondary mt-2">{{ $config['status'] }}</small>
                    @else
                    <p class="fw-semibold mb-2">Defina seu objetivo de estudo</p>
                    <p class="text-body-secondary mb-3">Acompanhe seu progresso em direção ao cargo ou à banca desejada.</p>
                    <button class="btn btn-primary align-self-start" data-bs-toggle="modal" data-bs-target="#modalMetaAprovacao">
                        <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Definir meta
                    </button>
                    @endif
                </div>
            </article>
        </div>
    </section>

    <section class="mb-4" aria-labelledby="dashboard-visao-geral">
        <h2 id="dashboard-visao-geral" class="h5 fw-bold mb-3">
            <i class="fa-solid fa-chart-simple text-primary me-2" aria-hidden="true"></i>Visão geral
        </h2>
        <div class="row g-3">
            <div class="col-12 col-lg-4">
                <article class="card h-100">
                    <div class="card-header d-flex align-items-center justify-content-between gap-2 p-2 p-sm-3">
                        <h3 class="h6 fw-bold mb-0">Aproveitamento geral</h3>
                        <i class="fa-solid fa-chart-pie text-primary fs-5" aria-hidden="true"></i>
                    </div>
                    <div class="card-body d-flex flex-column align-items-center justify-content-center p-2 p-sm-3">
                        @if($total > 0)
                        <div class="row justify-content-center w-100">
                            <div class="col-12 col-sm-8 col-lg-12 col-xl-10">
                                <div class="dashboard-chart dashboard-chart--overview">
                                    <canvas id="aproveitamentoChart" role="img" aria-label="Gráfico de aproveitamento geral: {{ $acertos }} acertos e {{ $erros }} erros"></canvas>
                                </div>
                            </div>
                        </div>
                        <strong class="fs-2 mt-1">{{ $percentual }}%</strong>
                        <span class="small text-body-secondary">Taxa geral de acertos</span>
                        @else
                        <i class="fa-solid fa-chart-pie text-primary fs-1 mb-3" aria-hidden="true"></i>
                        <p class="fw-semibold mb-1">Sem respostas ainda</p>
                        <p class="small text-body-secondary text-center mb-0">Resolva questões para visualizar seu aproveitamento.</p>
                        @endif
                        <div class="row w-100 mt-2 pt-2 border-top text-center">
                            <span class="col-4">
                                <strong class="d-block"><i class="fa-solid fa-list-check text-primary me-1" aria-hidden="true"></i>{{ number_format($total, 0, ',', '.') }}</strong>
                                <small class="text-body-secondary">Respondidas</small>
                            </span>
                            <span class="col-4">
                                <strong class="text-success d-block"><i class="fa-solid fa-circle-check me-1" aria-hidden="true"></i>{{ number_format($acertos, 0, ',', '.') }}</strong>
                                <small class="text-body-secondary">Acertos</small>
                            </span>
                            <span class="col-4">
                                <strong class="text-danger d-block"><i class="fa-solid fa-circle-xmark me-1" aria-hidden="true"></i>{{ number_format($erros, 0, ',', '.') }}</strong>
                                <small class="text-body-secondary">Erros</small>
                            </span>
                        </div>
                    </div>
                </article>
            </div>
            <div class="col-12 col-lg-8">
                <article class="card h-100">
                    <div class="card-header d-flex align-items-start justify-content-between flex-wrap gap-2 p-2 p-sm-3">
                        <div>
                            <h3 class="h6 fw-bold mb-1">
                                <i class="fa-solid fa-chart-column text-primary me-2" aria-hidden="true"></i>Desempenho diário
                            </h3>
                        </div>
                        <span class="badge text-bg-secondary">Últimos 14 dias</span>
                    </div>
                    <div class="card-body p-2 p-sm-3">
                        @if($temDesempenhoDiario)
                        <div class="dashboard-chart dashboard-chart--daily">
                            <canvas id="desempenhoDiarioChart" role="img" aria-label="Gráfico de barras com acertos e erros por dia nos últimos 14 dias"></canvas>
                        </div>
                        @else
                        <div class="text-center bg-body-tertiary rounded-3 p-4">
                            <i class="fa-solid fa-chart-column text-primary fs-2 mb-3" aria-hidden="true"></i>
                            <p class="fw-semibold mb-1">Nenhum estudo nos últimos 14 dias</p>
                            <p class="text-body-secondary small mb-0">Responda questões para acompanhar sua evolução aqui.</p>
                        </div>
                        @endif
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- ============================================================ --}}
    {{--  CADERNO DE ERROS — bloco com variáveis prefixadas "caderno" --}}
    {{-- ============================================================ --}}
    @php
    // === Caderno de Erros (prefixo "caderno" evita conflito com variáveis do dashboard) ===
    $cadernoStatusPendente = (int) ($statusCounts->get('pendente') ?? 0);
    $cadernoStatusSuperado = (int) ($statusCounts->get('superado') ?? 0);
    $cadernoTemStatus      = ($cadernoStatusPendente + $cadernoStatusSuperado) > 0;

    $cadernoClassificacaoLabels = [
        'chute'            => 'Chute',
        'distracao'        => 'Distração',
        'motivo_livre'     => 'Motivo livre',
        'nao_classificado' => 'Não classificado',
    ];
    $cadernoClassificacaoData = collect($cadernoClassificacaoLabels)
        ->map(fn ($label, $key) => [
            'label' => $label,
            'value' => (int) ($classificacao->get($key) ?? 0),
            'key'   => $key,
        ])
        ->filter(fn ($item) => $item['value'] > 0)
        ->values();
    $cadernoTemClassificacao = $cadernoClassificacaoData->isNotEmpty();

    $cadernoDias = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->format('Y-m-d'));
    $cadernoDatasFormatadas = $cadernoDias->map(fn ($d) => \Carbon\Carbon::parse($d)->format('d/m'))->values();

    $cadernoPendentesPorDia = $cadernoDias->map(function ($d) use ($errosPorDia) {
        $dia = $errosPorDia->get($d);
        return $dia ? (int) $dia->get('pendente', 0) : 0;
    })->values();

    $cadernoSuperadosPorDia = $cadernoDias->map(function ($d) use ($errosPorDia) {
        $dia = $errosPorDia->get($d);
        return $dia ? (int) $dia->get('superado', 0) : 0;
    })->values();

    $cadernoTemErrosPorDia = ($cadernoPendentesPorDia->sum() + $cadernoSuperadosPorDia->sum()) > 0;

    $cadernoMateriasLabels  = $errosPorMateria->keys()->values();
    $cadernoMateriasValores = $errosPorMateria->values()->map(fn ($v) => (int) $v);
    $cadernoTemErrosPorMateria = $cadernoMateriasValores->sum() > 0;
    @endphp

    <section class="mb-4" aria-labelledby="caderno-visao-geral">
        <h2 id="caderno-visao-geral" class="h5 fw-bold mb-3">
            <i class="fa-solid fa-book-open text-danger me-2" aria-hidden="true"></i>
            Caderno de Erros
        </h2>
        <div class="row g-3 mb-3">
            <div class="col-12 col-lg-4">
                <article class="card h-100 border-danger-subtle">
                    <div class="card-header d-flex align-items-center justify-content-between gap-2 p-2 p-sm-3">
                        <h3 class="h6 fw-bold mb-0">Status do caderno</h3>
                        <i class="fa-solid fa-circle-half-stroke text-danger fs-5" aria-hidden="true"></i>
                    </div>
                    <div class="card-body d-flex flex-column align-items-center justify-content-center p-2 p-sm-3">
                        @if($cadernoTemStatus)
                        <div class="row justify-content-center w-100">
                            <div class="col-12 col-sm-8 col-lg-12 col-xl-10">
                                <div class="dashboard-chart dashboard-chart--status">
                                    <canvas id="statusCadernoChart"
                                        role="img"
                                        aria-label="Gráfico de status do caderno de erros: {{ $cadernoStatusPendente }} pendentes e {{ $cadernoStatusSuperado }} superados"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="row w-100 mt-2 pt-2 border-top text-center">
                            <span class="col-6">
                                <strong class="text-danger d-block">
                                    <i class="fa-solid fa-hourglass-half me-1" aria-hidden="true"></i>{{ number_format($cadernoStatusPendente, 0, ',', '.') }}
                                </strong>
                                <small class="text-body-secondary">Pendentes</small>
                            </span>
                            <span class="col-6">
                                <strong class="text-success d-block">
                                    <i class="fa-solid fa-circle-check me-1" aria-hidden="true"></i>{{ number_format($cadernoStatusSuperado, 0, ',', '.') }}
                                </strong>
                                <small class="text-body-secondary">Superados</small>
                            </span>
                        </div>
                        @else
                        <i class="fa-solid fa-circle-half-stroke text-danger fs-1 mb-3" aria-hidden="true"></i>
                        <p class="fw-semibold mb-1">Sem erros registrados</p>
                        <p class="small text-body-secondary text-center mb-0">Resolva questões para alimentar seu caderno de erros.</p>
                        @endif
                    </div>
                </article>
            </div>

            <div class="col-12 col-lg-8">
                <article class="card h-100 border-danger-subtle">
                    <div class="card-header d-flex align-items-start justify-content-between flex-wrap gap-2 p-2 p-sm-3">
                        <div>
                            <h3 class="h6 fw-bold mb-1">
                                <i class="fa-solid fa-chart-column text-danger me-2" aria-hidden="true"></i>Erros por dia
                            </h3>
                        </div>
                        <span class="badge text-bg-secondary">Últimos 14 dias</span>
                    </div>
                    <div class="card-body p-2 p-sm-3">
                        @if($cadernoTemErrosPorDia)
                        <div class="dashboard-chart dashboard-chart--errors-daily">
                            <canvas id="errosPorDiaChart"
                                role="img"
                                aria-label="Gráfico de barras empilhadas com erros pendentes e superados por dia nos últimos 14 dias"></canvas>
                        </div>
                        @else
                        <div class="text-center bg-body-tertiary rounded-3 p-4">
                            <i class="fa-solid fa-chart-column text-danger fs-2 mb-3" aria-hidden="true"></i>
                            <p class="fw-semibold mb-1">Nenhum erro nos últimos 14 dias</p>
                            <p class="text-body-secondary small mb-0">Os erros registrados aparecerão aqui.</p>
                        </div>
                        @endif
                    </div>
                </article>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-12 col-lg-6">
                <article class="card h-100 border-danger-subtle">
                    <div class="card-header d-flex align-items-center justify-content-between gap-2 p-2 p-sm-3">
                        <h3 class="h6 fw-bold mb-0">Classificação dos erros</h3>
                        <i class="fa-solid fa-tags text-danger fs-5" aria-hidden="true"></i>
                    </div>
                    <div class="card-body d-flex flex-column align-items-center justify-content-center p-2 p-sm-3">
                        @if($cadernoTemClassificacao)
                        <div class="row justify-content-center w-100">
                            <div class="col-12 col-sm-8 col-lg-12 col-xl-10">
                                <div class="dashboard-chart dashboard-chart--classification">
                                    <canvas id="classificacaoErrosChart"
                                        role="img"
                                        aria-label="Gráfico de classificação dos erros do caderno por motivo"></canvas>
                                </div>
                            </div>
                        </div>
                        @else
                        <i class="fa-solid fa-tags text-danger fs-1 mb-3" aria-hidden="true"></i>
                        <p class="fw-semibold mb-1">Nenhum erro classificado</p>
                        <p class="small text-body-secondary text-center mb-0">Informe o motivo dos erros para ver o padrão aqui.</p>
                        @endif
                    </div>
                </article>
            </div>

            <div class="col-12 col-lg-6">
                <article class="card h-100 border-danger-subtle">
                    <div class="card-header d-flex align-items-center justify-content-between gap-2 p-2 p-sm-3">
                        <h3 class="h6 fw-bold mb-0">Erros por matéria</h3>
                        <i class="fa-solid fa-list-ol text-danger fs-5" aria-hidden="true"></i>
                    </div>
                    <div class="card-body p-2 p-sm-3">
                        @if($cadernoTemErrosPorMateria)
                        <div class="dashboard-chart dashboard-chart--subject">
                            <canvas id="errosPorMateriaChart"
                                role="img"
                                aria-label="Gráfico de barras horizontais com o total de erros por matéria"></canvas>
                        </div>
                        @else
                        <div class="text-center bg-body-tertiary rounded-3 p-4">
                            <i class="fa-solid fa-list-ol text-danger fs-2 mb-3" aria-hidden="true"></i>
                            <p class="fw-semibold mb-1">Sem erros por matéria</p>
                            <p class="text-body-secondary small mb-0">Resolva questões para ver o ranking.</p>
                        </div>
                        @endif
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="row g-4 align-items-start mb-4" aria-label="Domínios acompanhados">
        <div class="col-12 col-xl-6">
            <article class="card">
                <div class="card-header d-flex align-items-start justify-content-between flex-wrap gap-3 p-3 p-lg-4">
                    <div>
                        <h2 class="h5 fw-bold mb-1" id="dashboard-dominio-bancas">
                            <i class="fa-solid fa-building-columns text-primary me-2" aria-hidden="true"></i>Domínio da banca
                        </h2>
                        <p class="text-body-secondary small mb-0">Desempenho por banca examinadora.</p>
                    </div>
                    @unless($dominiosBanca->isEmpty())
                    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalDominioBanca">
                        <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Cadastrar
                    </button>
                    @endunless
                </div>
                <div class="card-body p-3 p-lg-4">
                    @if($dominiosBanca->isEmpty())
                    <div class="text-center bg-body-tertiary rounded-3 p-4">
                        <i class="fa-solid fa-building-columns text-primary fs-2 mb-3" aria-hidden="true"></i>
                        <p class="fw-semibold mb-1">Nenhuma banca acompanhada</p>
                        <p class="text-body-secondary small mb-3">Selecione as bancas que deseja acompanhar.</p>
                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalDominioBanca">
                            <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Cadastrar banca
                        </button>
                    </div>
                    @else
                    <div class="row row-cols-1 g-3">
                        @foreach($dominiosBanca as $dominio)
                        @php
                        $porcentagemDominio = $dominio->porcentagemDominio();
                        $dominioPct = max(0, min(100, (float) $porcentagemDominio));
                        @endphp
                        <div class="col">
                            <div class="border rounded-3 p-3">
                                <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                                    <div class="flex-grow-1">
                                        <h3 class="h6 fw-bold text-break mb-1">{{ $dominio->banca->nome }}</h3>
                                        <small class="text-body-secondary">{{ $dominio->total_questoes_banca }} questões disponíveis</small>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                        <strong class="text-primary">{{ $porcentagemDominio }}%</strong>
                                        <form action="{{ route('dashboard.dominio-bancas.destroy', $dominio) }}" method="POST" class="m-0" onsubmit="return confirm('Tem certeza que deseja excluir o domínio desta banca?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Excluir domínio de {{ $dominio->banca->nome }}" title="Excluir domínio">
                                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                <div class="progress mb-3" role="progressbar" aria-label="Domínio de {{ $dominio->banca->nome }}" aria-valuenow="{{ $dominioPct }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="progress-bar bg-primary" style="width: {{ $dominioPct }}%"></div>
                                </div>
                                <div class="d-flex flex-wrap justify-content-between gap-2 small">
                                    <span><i class="fa-solid fa-circle-check text-success me-1" aria-hidden="true"></i>Acertos: <strong>{{ $dominio->qtd_acertos }}</strong></span>
                                    <span><i class="fa-solid fa-circle-xmark text-danger me-1" aria-hidden="true"></i>Erros: <strong>{{ $dominio->qtd_erros }}</strong></span>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>
            </article>
        </div>

        <div class="col-12 col-xl-6">
            <article class="card">
                <div class="card-header d-flex align-items-start justify-content-between flex-wrap gap-3 p-3 p-lg-4">
                    <div>
                        <h2 class="h5 fw-bold mb-1" id="dashboard-dominio-materias">
                            <i class="fa-solid fa-book text-primary me-2" aria-hidden="true"></i>Domínio da matéria
                        </h2>
                        <p class="text-body-secondary small mb-0">Desempenho por matéria estudada.</p>
                    </div>
                    @unless($dominiosMateria->isEmpty())
                    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalDominioMateria">
                        <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Cadastrar
                    </button>
                    @endunless
                </div>
                <div class="card-body p-3 p-lg-4">
                    @if($dominiosMateria->isEmpty())
                    <div class="text-center bg-body-tertiary rounded-3 p-4">
                        <i class="fa-solid fa-book text-primary fs-2 mb-3" aria-hidden="true"></i>
                        <p class="fw-semibold mb-1">Nenhuma matéria acompanhada</p>
                        <p class="text-body-secondary small mb-3">Selecione as matérias que deseja acompanhar.</p>
                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalDominioMateria">
                            <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Cadastrar matéria
                        </button>
                    </div>
                    @else
                    <div class="row row-cols-1 g-3">
                        @foreach($dominiosMateria as $dominio)
                        @php
                        $porcentagemDominio = $dominio->porcentagemDominio();
                        $dominioPct = max(0, min(100, (float) $porcentagemDominio));
                        @endphp
                        <div class="col">
                            <div class="border rounded-3 p-3">
                                <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                                    <div class="flex-grow-1">
                                        <h3 class="h6 fw-bold text-break mb-1">{{ $dominio->materia->nome }}</h3>
                                        <small class="text-body-secondary">{{ $dominio->total_questoes_materia }} questões disponíveis</small>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                        <strong class="text-primary">{{ $porcentagemDominio }}%</strong>
                                        <form action="{{ route('dashboard.dominio-materias.destroy', $dominio) }}" method="POST" class="m-0" onsubmit="return confirm('Tem certeza que deseja excluir o domínio desta matéria?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Excluir domínio de {{ $dominio->materia->nome }}" title="Excluir domínio">
                                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                <div class="progress mb-3" role="progressbar" aria-label="Domínio de {{ $dominio->materia->nome }}" aria-valuenow="{{ $dominioPct }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="progress-bar bg-primary" style="width: {{ $dominioPct }}%"></div>
                                </div>
                                <div class="d-flex flex-wrap justify-content-between gap-2 small">
                                    <span><i class="fa-solid fa-circle-check text-success me-1" aria-hidden="true"></i>Acertos: <strong>{{ $dominio->qtd_acertos }}</strong></span>
                                    <span><i class="fa-solid fa-circle-xmark text-danger me-1" aria-hidden="true"></i>Erros: <strong>{{ $dominio->qtd_erros }}</strong></span>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>
            </article>
        </div>
    </section>

    <section class="row" aria-labelledby="dashboard-minha-evolucao">
        <div class="col-12">
            <article class="card">
                <div class="card-header p-3 p-lg-4">
                    <h2 id="dashboard-minha-evolucao" class="h5 fw-bold mb-0">
                        <i class="fa-solid fa-arrow-trend-up text-primary me-2" aria-hidden="true"></i>Minha evolução
                    </h2>
                </div>
                <div class="card-body p-3 p-lg-4">
                    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3">
                        <div class="col">
                            <div class="bg-body-tertiary border rounded-3 p-3 h-100">
                                <div class="d-flex align-items-center gap-3">
                                    <i class="fa-solid fa-graduation-cap text-primary fs-4" aria-hidden="true"></i>
                                    <div>
                                        <small class="text-body-secondary">Nível do estudante</small>
                                        <div class="fw-bold text-break">{{ $nivel['titulo'] }}</div>
                                    </div>
                                </div>
                                @if($nivel['meta'])
                                <div class="progress mt-3" role="progressbar" aria-label="Progresso para o próximo nível" aria-valuenow="{{ $nivelPct }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="progress-bar bg-primary" style="width: {{ $nivelPct }}%"></div>
                                </div>
                                @endif
                                <p class="small text-body-secondary mt-2 mb-0">
                                    @if($nivel['proximo'])
                                    Faltam {{ $nivelRestante }} questões para <strong>{{ $nivel['proximo'] }}</strong>.
                                    @else
                                    Nível máximo alcançado!
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="col">
                            <div class="border rounded-3 p-3 h-100 d-flex align-items-center gap-3">
                                <i class="fa-solid fa-fire text-warning fs-4" aria-hidden="true"></i>
                                <div>
                                    <small class="text-body-secondary">Sequência atual</small>
                                    <div class="fw-bold">{{ $streak }} {{ $streak === 1 ? 'dia' : 'dias' }}</div>
                                    <small class="text-body-secondary">{{ $streak === 0 ? 'Comece hoje' : ($streak < 7 ? 'Continue assim' : ($streak < 30 ? 'Incrível!' : 'Lendário!')) }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="border rounded-3 p-3 h-100 d-flex align-items-center gap-3">
                                <i class="fa-solid fa-calendar-check text-primary fs-4" aria-hidden="true"></i>
                                <div>
                                    <small class="text-body-secondary">Último estudo</small>
                                    <div class="fw-bold text-break">{{ $ultimaRespostaLabel }}</div>
                                    <small class="text-body-secondary">{{ $diasSemResponder === 0 ? 'Em dia' : ($diasSemResponder === 1 ? 'Mantenha o ritmo' : ($diasSemResponder !== null && $diasSemResponder > 1 ? 'Retome os estudos' : 'Sem respostas')) }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="border rounded-3 p-3 h-100 d-flex align-items-center gap-3">
                                <i class="fa-solid fa-book-open text-primary fs-4" aria-hidden="true"></i>
                                <div>
                                    <small class="text-body-secondary">Matérias cadastradas</small>
                                    <div class="fw-bold">{{ $materias->count() }}</div>
                                    <small class="text-body-secondary">{{ $materiasComResposta }} iniciada{{ $materiasComResposta !== 1 ? 's' : '' }}</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </article>
        </div>
    </section>
</div>

{{-- Modal Domínio da Banca --}}
<div class="modal fade" id="modalDominioBanca" tabindex="-1"
    aria-labelledby="modalDominioBancaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('dashboard.dominio-bancas.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-semibold" id="modalDominioBancaLabel">
                    Cadastrar bancas para acompanhar
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>

            <div class="modal-body">
                @if($errosBancas->isNotEmpty())
                <div class="alert alert-danger py-2">
                    @foreach($errosBancas as $erroBanca)
                    <div>{{ $erroBanca }}</div>
                    @endforeach
                </div>
                @endif

                @forelse($bancas as $banca)
                @php
                $jaAcompanhada = in_array($banca->id, $bancasAcompanhadasIds);
                @endphp
                <div class="form-check py-2 border-bottom">
                    <input class="form-check-input" type="checkbox"
                        name="bancas[]" value="{{ $banca->id }}"
                        id="dominio-banca-{{ $banca->id }}"
                        @checked($jaAcompanhada) @disabled($jaAcompanhada)>
                    <label class="form-check-label w-100" for="dominio-banca-{{ $banca->id }}">
                        <span class="fw-medium">{{ $banca->nome }}</span>
                        <small class="d-block text-body-secondary">
                            {{ $banca->questoes_count }} questões
                            @if($jaAcompanhada)
                            · já acompanhada
                            @endif
                        </small>
                    </label>
                </div>
                @empty
                <p class="text-body-secondary mb-0">Nenhuma banca cadastrada.</p>
                @endforelse
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" @disabled($todasBancasAcompanhadas)>
                    Acompanhar selecionadas
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Domínio da Matéria --}}
<div class="modal fade" id="modalDominioMateria" tabindex="-1"
    aria-labelledby="modalDominioMateriaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('dashboard.dominio-materias.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-semibold" id="modalDominioMateriaLabel">
                    Cadastrar matérias para acompanhar
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>

            <div class="modal-body">
                @if($errosMaterias->isNotEmpty())
                <div class="alert alert-danger py-2" role="alert">
                    @foreach($errosMaterias as $erroMateria)
                    <div>{{ $erroMateria }}</div>
                    @endforeach
                </div>
                @endif

                @forelse($materiasDominio as $materia)
                @php
                $jaAcompanhada = in_array($materia->id, $materiasAcompanhadasIds);
                $selecionada = in_array($materia->id, old('materias', []));
                @endphp
                <div class="form-check py-2 border-bottom">
                    <input class="form-check-input" type="checkbox"
                        name="materias[]" value="{{ $materia->id }}"
                        id="dominio-materia-{{ $materia->id }}"
                        @checked($jaAcompanhada || $selecionada) @disabled($jaAcompanhada)>
                    <label class="form-check-label w-100" for="dominio-materia-{{ $materia->id }}">
                        <span class="fw-medium">{{ $materia->nome }}</span>
                        <small class="d-block text-body-secondary">
                            {{ $materia->questoes_count }} questões
                            @if($jaAcompanhada)
                            · já acompanhada
                            @endif
                        </small>
                    </label>
                </div>
                @empty
                <p class="text-body-secondary mb-0">Nenhuma matéria cadastrada.</p>
                @endforelse
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" @disabled($todasMateriasAcompanhadas)>
                    Acompanhar selecionadas
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    @if($abrirModalDominioBanca)
    const modalDominioBanca = document.getElementById('modalDominioBanca');
    if (modalDominioBanca && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalDominioBanca).show();
    }
    @endif

    @if($abrirModalDominioMateria)
    const modalDominioMateria = document.getElementById('modalDominioMateria');
    if (modalDominioMateria && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalDominioMateria).show();
    }
    @endif

    if (typeof Chart === 'undefined') {
        return;
    }

    const rootStyles = getComputedStyle(document.documentElement);
    const chartColors = {
        success: rootStyles.getPropertyValue('--bs-success').trim() || '#198754',
        danger: rootStyles.getPropertyValue('--bs-danger').trim() || '#dc3545',
        body: rootStyles.getPropertyValue('--bs-body-color').trim() || '#dee2e6',
        border: rootStyles.getPropertyValue('--bs-border-color').trim() || '#495057',
        surface: rootStyles.getPropertyValue('--bs-body-bg').trim() || '#212529',
    };
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // ============ DASHBOARD — Aproveitamento geral ============
    const aproveitamentoCanvas = document.getElementById('aproveitamentoChart');
    if (aproveitamentoCanvas) {
        new Chart(aproveitamentoCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Acertos', 'Erros'],
                datasets: [{
                    data: [{{ (int) $acertos }}, {{ (int) $erros }}],
                    backgroundColor: [chartColors.success, chartColors.danger],
                    borderColor: chartColors.surface,
                    borderWidth: 4,
                    hoverOffset: 4,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                animation: reduceMotion ? false : undefined,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ': ' + context.parsed + ' questão(ões)';
                            },
                        },
                    },
                },
            },
        });
    }

    // ============ DASHBOARD — Desempenho diário ============
    const desempenhoCanvas = document.getElementById('desempenhoDiarioChart');
    if (desempenhoCanvas) {
        new Chart(desempenhoCanvas, {
            type: 'bar',
            data: {
                labels: @json($datasFormatadas),
                datasets: [
                    {
                        label: 'Acertos',
                        data: @json($acertosData),
                        backgroundColor: chartColors.success,
                        borderRadius: 4,
                        barPercentage: 0.7,
                        categoryPercentage: 0.75,
                    },
                    {
                        label: 'Erros',
                        data: @json($errosData),
                        backgroundColor: chartColors.danger,
                        borderRadius: 4,
                        barPercentage: 0.7,
                        categoryPercentage: 0.75,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: reduceMotion ? false : undefined,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            color: chartColors.body,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 12,
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: chartColors.body, autoSkip: true, maxRotation: 0, maxTicksLimit: 14 },
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: chartColors.border },
                        border: { display: false },
                        ticks: { color: chartColors.body, precision: 0 },
                    },
                },
            },
        });
    }
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // ============ CADERNO DE ERROS — gráficos ============
    const hasCadernoCharts = document.getElementById('statusCadernoChart')
        || document.getElementById('classificacaoErrosChart')
        || document.getElementById('errosPorDiaChart')
        || document.getElementById('errosPorMateriaChart');

    if (!hasCadernoCharts || typeof Chart === 'undefined') {
        return;
    }

    const rootStyles = getComputedStyle(document.documentElement);
    const chartColors = {
        success:   rootStyles.getPropertyValue('--bs-success').trim()   || '#198754',
        danger:    rootStyles.getPropertyValue('--bs-danger').trim()    || '#dc3545',
        warning:   rootStyles.getPropertyValue('--bs-warning').trim()   || '#ffc107',
        info:      rootStyles.getPropertyValue('--bs-info').trim()      || '#0dcaf0',
        primary:   rootStyles.getPropertyValue('--bs-primary').trim()   || '#0d6efd',
        secondary: rootStyles.getPropertyValue('--bs-secondary').trim() || '#6c757d',
        body:      rootStyles.getPropertyValue('--bs-body-color').trim() || '#dee2e6',
        border:    rootStyles.getPropertyValue('--bs-border-color').trim() || '#495057',
        surface:   rootStyles.getPropertyValue('--bs-body-bg').trim()   || '#212529',
    };
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // ---- Caderno: Status (Pendente × Superado) ----
    const statusCanvas = document.getElementById('statusCadernoChart');
    if (statusCanvas) {
        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Pendente', 'Superado'],
                datasets: [{
                    data: [{{ $cadernoStatusPendente }}, {{ $cadernoStatusSuperado }}],
                    backgroundColor: [chartColors.danger, chartColors.success],
                    borderColor: chartColors.surface,
                    borderWidth: 4,
                    hoverOffset: 4,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                animation: reduceMotion ? false : undefined,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => ctx.label + ': ' + ctx.parsed + ' erro(s)',
                        },
                    },
                },
            },
        });
    }

    // ---- Caderno: Classificação dos erros ----
    const classificacaoCanvas = document.getElementById('classificacaoErrosChart');
    if (classificacaoCanvas) {
        const corPorTipo = {
            chute:            chartColors.warning,
            distracao:        chartColors.info,
            motivo_livre:     chartColors.primary,
            nao_classificado: chartColors.secondary,
        };
        const chaves = @json($cadernoClassificacaoData->pluck('key'));

        new Chart(classificacaoCanvas, {
            type: 'doughnut',
            data: {
                labels: @json($cadernoClassificacaoData->pluck('label')),
                datasets: [{
                    data: @json($cadernoClassificacaoData->pluck('value')),
                    backgroundColor: chaves.map(k => corPorTipo[k] || chartColors.secondary),
                    borderColor: chartColors.surface,
                    borderWidth: 4,
                    hoverOffset: 4,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                animation: reduceMotion ? false : undefined,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: chartColors.body,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 14,
                            boxWidth: 8,
                        },
                    },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => ctx.label + ': ' + ctx.parsed + ' erro(s)',
                        },
                    },
                },
            },
        });
    }

    // ---- Caderno: Erros por dia (barra empilhada) ----
    const errosPorDiaCanvas = document.getElementById('errosPorDiaChart');
    if (errosPorDiaCanvas) {
        new Chart(errosPorDiaCanvas, {
            type: 'bar',
            data: {
                labels: @json($cadernoDatasFormatadas),
                datasets: [
                    {
                        label: 'Pendente',
                        data: @json($cadernoPendentesPorDia),
                        backgroundColor: chartColors.danger,
                        borderRadius: 4,
                        barPercentage: 0.7,
                        categoryPercentage: 0.75,
                    },
                    {
                        label: 'Superado',
                        data: @json($cadernoSuperadosPorDia),
                        backgroundColor: chartColors.success,
                        borderRadius: 4,
                        barPercentage: 0.7,
                        categoryPercentage: 0.75,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: reduceMotion ? false : undefined,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            color: chartColors.body,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 12,
                        },
                    },
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: chartColors.body, autoSkip: true, maxRotation: 0, maxTicksLimit: 14 },
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        grid: { color: chartColors.border },
                        border: { display: false },
                        ticks: { color: chartColors.body, precision: 0 },
                    },
                },
            },
        });
    }

    // ---- Caderno: Erros por matéria (barra horizontal) ----
    const errosPorMateriaCanvas = document.getElementById('errosPorMateriaChart');
    if (errosPorMateriaCanvas) {
        new Chart(errosPorMateriaCanvas, {
            type: 'bar',
            data: {
                labels: @json($cadernoMateriasLabels),
                datasets: [{
                    label: 'Erros',
                    data: @json($cadernoMateriasValores),
                    backgroundColor: chartColors.primary,
                    borderRadius: 4,
                    barPercentage: 0.7,
                    categoryPercentage: 0.75,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                animation: reduceMotion ? false : undefined,
                plugins: { legend: { display: false } },
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: { color: chartColors.border },
                        border: { display: false },
                        ticks: { color: chartColors.body, precision: 0 },
                    },
                    y: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: chartColors.body },
                    },
                },
            },
        });
    }
});
</script>
@endpush
