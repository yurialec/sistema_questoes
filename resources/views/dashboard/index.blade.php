@extends('layouts.app')

@section('title', 'Dashboard')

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
        $maiorTotalDiario = max(1, (int) collect($acertosData)->map(
            fn ($acertosDia, $indice) => (int) $acertosDia + (int) ($errosData[$indice] ?? 0)
        )->max());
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
                            <p class="text-body-secondary mb-0">Sugestão de estudo para hoje, com base na sua grade.</p>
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
                        @endphp
                        <small class="text-body-secondary">Cargo-alvo</small>
                        <p class="fw-semibold text-break mb-3">{{ $metaAtiva->cargo->nome }}</p>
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
                        <p class="text-body-secondary mb-3">Acompanhe seu progresso em direção ao cargo desejado.</p>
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
        <div class="row row-cols-2 row-cols-xl-4 g-3 g-lg-4">
            <div class="col">
                <article class="card h-100">
                    <div class="card-body p-3 p-lg-4">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                            <span class="small text-body-secondary">Aproveitamento</span>
                            <i class="fa-solid fa-chart-pie text-primary fs-5" aria-hidden="true"></i>
                        </div>
                        <strong class="fs-3 d-block">{{ $total > 0 ? $percentual . '%' : '—' }}</strong>
                        <div class="progress mt-2" role="progressbar" aria-label="Aproveitamento" aria-valuenow="{{ $total > 0 ? $aproveitamento : 0 }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar bg-primary" style="width: {{ $total > 0 ? $aproveitamento : 0 }}%"></div>
                        </div>
                        <small class="text-body-secondary d-block mt-2">{{ $total > 0 ? 'Taxa de acertos' : 'Sem respostas ainda' }}</small>
                    </div>
                </article>
            </div>
            <div class="col">
                <article class="card h-100">
                    <div class="card-body p-3 p-lg-4">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                            <span class="small text-body-secondary">Questões respondidas</span>
                            <i class="fa-solid fa-list-check text-primary fs-5" aria-hidden="true"></i>
                        </div>
                        <strong class="fs-3 d-block">{{ number_format($total, 0, ',', '.') }}</strong>
                        <small class="text-body-secondary">Total acumulado</small>
                    </div>
                </article>
            </div>
            <div class="col">
                <article class="card h-100">
                    <div class="card-body p-3 p-lg-4">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                            <span class="small text-body-secondary">Acertos</span>
                            <i class="fa-solid fa-circle-check text-success fs-5" aria-hidden="true"></i>
                        </div>
                        <strong class="fs-3 text-success d-block">{{ number_format($acertos, 0, ',', '.') }}</strong>
                        <small class="text-body-secondary">{{ $total > 0 ? round($acertos / $total * 100) . '% do total' : 'Sem respostas' }}</small>
                    </div>
                </article>
            </div>
            <div class="col">
                <article class="card h-100">
                    <div class="card-body p-3 p-lg-4">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                            <span class="small text-body-secondary">Erros</span>
                            <i class="fa-solid fa-circle-xmark text-danger fs-5" aria-hidden="true"></i>
                        </div>
                        <strong class="fs-3 text-danger d-block">{{ number_format($erros, 0, ',', '.') }}</strong>
                        <small class="text-body-secondary">{{ $total > 0 ? round($erros / $total * 100) . '% do total' : 'Sem respostas' }}</small>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="row g-4 mb-4" aria-label="Desempenho e evolução">
        <div class="col-12 col-xl-8">
            <article class="card h-100">
                <div class="card-header d-flex align-items-start justify-content-between flex-wrap gap-3 p-3 p-lg-4">
                    <div>
                        <h2 class="h5 fw-bold mb-1">
                            <i class="fa-solid fa-chart-column text-primary me-2" aria-hidden="true"></i>Desempenho diário
                        </h2>
                        <p class="text-body-secondary small mb-0">Questões respondidas nos últimos 14 dias</p>
                    </div>
                    <span class="badge text-bg-secondary">Últimos 14 dias</span>
                </div>
                <div class="card-body p-3 p-lg-4">
                    @if($temDesempenhoDiario)
                        <div class="d-flex flex-wrap gap-3 small mb-3" aria-label="Legenda">
                            <span><i class="fa-solid fa-square text-success me-1" aria-hidden="true"></i>Acertos</span>
                            <span><i class="fa-solid fa-square text-danger me-1" aria-hidden="true"></i>Erros</span>
                        </div>
                        <div class="vstack gap-2">
                            @foreach($datasFormatadas as $i => $dia)
                                @php
                                    $acertosDia = (int) ($acertosData[$i] ?? 0);
                                    $errosDia = (int) ($errosData[$i] ?? 0);
                                    $larguraAcertos = round($acertosDia / $maiorTotalDiario * 100, 2);
                                    $larguraErros = round($errosDia / $maiorTotalDiario * 100, 2);
                                @endphp
                                <div class="row g-2 align-items-center py-2 border-bottom">
                                    <div class="col-12 col-sm-2">
                                        <span class="small fw-semibold">{{ $dia }}</span>
                                    </div>
                                    <div class="col-12 col-sm-7">
                                        <div class="progress" role="progressbar" aria-label="{{ $dia }}: {{ $acertosDia }} acertos e {{ $errosDia }} erros" aria-valuenow="{{ $acertosDia + $errosDia }}" aria-valuemin="0" aria-valuemax="{{ $maiorTotalDiario }}">
                                            <div class="progress-bar bg-success" style="width: {{ $larguraAcertos }}%">
                                                <span class="visually-hidden">{{ $acertosDia }} acertos</span>
                                            </div>
                                            <div class="progress-bar bg-danger" style="width: {{ $larguraErros }}%">
                                                <span class="visually-hidden">{{ $errosDia }} erros</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-3">
                                        <div class="d-flex justify-content-sm-end gap-3 small">
                                            <span class="text-success" title="Acertos"><i class="fa-solid fa-check me-1" aria-hidden="true"></i>{{ $acertosDia }}</span>
                                            <span class="text-danger" title="Erros"><i class="fa-solid fa-xmark me-1" aria-hidden="true"></i>{{ $errosDia }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center bg-body-tertiary rounded-3 p-5">
                            <i class="fa-solid fa-chart-column text-primary fs-2 mb-3" aria-hidden="true"></i>
                            <p class="fw-semibold mb-1">Nenhum estudo nos últimos 14 dias</p>
                            <p class="text-body-secondary small mb-0">Responda questões para acompanhar sua evolução aqui.</p>
                        </div>
                    @endif
                </div>
            </article>
        </div>
        <div class="col-12 col-xl-4">
            <article class="card h-100">
                <div class="card-header p-3 p-lg-4">
                    <h2 class="h5 fw-bold mb-0">
                        <i class="fa-solid fa-arrow-trend-up text-primary me-2" aria-hidden="true"></i>Minha evolução
                    </h2>
                </div>
                <div class="card-body p-3 p-lg-4">
                    <div class="bg-body-tertiary rounded-3 p-3 mb-2">
                        <div class="d-flex align-items-center gap-3">
                            <i class="fa-solid fa-graduation-cap text-primary fs-4" aria-hidden="true"></i>
                            <div class="flex-grow-1">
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
                    <div class="list-group list-group-flush">
                        <div class="list-group-item bg-transparent px-0 py-3">
                            <div class="d-flex align-items-center gap-3">
                                <i class="fa-solid fa-fire text-warning fs-5" aria-hidden="true"></i>
                                <div class="flex-grow-1">
                                    <small class="text-body-secondary">Sequência atual</small>
                                    <div class="fw-bold">{{ $streak }} {{ $streak === 1 ? 'dia' : 'dias' }}</div>
                                </div>
                                <small class="text-body-secondary text-end">{{ $streak === 0 ? 'Comece hoje' : ($streak < 7 ? 'Continue assim' : ($streak < 30 ? 'Incrível!' : 'Lendário!')) }}</small>
                            </div>
                        </div>
                        <div class="list-group-item bg-transparent px-0 py-3">
                            <div class="d-flex align-items-center gap-3">
                                <i class="fa-solid fa-calendar-check text-primary fs-5" aria-hidden="true"></i>
                                <div class="flex-grow-1">
                                    <small class="text-body-secondary">Último estudo</small>
                                    <div class="fw-bold text-break">{{ $ultimaRespostaLabel }}</div>
                                </div>
                                <small class="text-body-secondary text-end">{{ $diasSemResponder === 0 ? 'Em dia' : ($diasSemResponder === 1 ? 'Mantenha o ritmo' : ($diasSemResponder !== null && $diasSemResponder > 1 ? 'Retome os estudos' : 'Sem respostas')) }}</small>
                            </div>
                        </div>
                        <div class="list-group-item bg-transparent px-0 pt-3 pb-0">
                            <div class="d-flex align-items-center gap-3">
                                <i class="fa-solid fa-book-open text-primary fs-5" aria-hidden="true"></i>
                                <div class="flex-grow-1">
                                    <small class="text-body-secondary">Matérias cadastradas</small>
                                    <div class="fw-bold">{{ $materias->count() }}</div>
                                </div>
                                <small class="text-body-secondary text-end">{{ $materiasComResposta }} iniciada{{ $materiasComResposta !== 1 ? 's' : '' }}</small>
                            </div>
                        </div>
                    </div>
                </div>
            </article>
        </div>
    </section>

    <section class="row g-4 align-items-start" aria-label="Domínios acompanhados">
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
<script>
document.addEventListener('DOMContentLoaded', function () {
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
});
</script>
@endpush
