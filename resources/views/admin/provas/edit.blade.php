@extends('layouts.app')

@section('title', 'Editar prova')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
        <div>
            <h1 class="h4 fw-bold mb-1">Editar prova</h1>
            <p class="text-body-secondary small mb-0">
                {{ $prova->cargo->orgao->nome ?? 'Órgão não informado' }}
                <span class="mx-1">•</span>
                {{ $prova->cargo->nome ?? 'Cargo não informado' }}
            </p>
        </div>
        <a href="{{ route('admin.provas.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
            Voltar para provas
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold mb-1">Corrija os campos indicados:</div>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif


    <div class="card border-0 shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center gap-3">
            <h2 class="h6 fw-bold mb-0">Questões da prova</h2>
            <span class="badge bg-secondary">{{ $questoes->total() }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Questão</th>
                        <th scope="col">Matéria</th>
                        <th scope="col">Assunto</th>
                        <th scope="col">Enunciado</th>
                        <th scope="col" class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($questoes as $questao)
                        <tr>
                            <td>
                                <span class="fw-semibold">#{{ $questao->numero ?? $questao->id }}</span>
                                <small class="d-block text-body-secondary">{{ $questao->codigo }}</small>
                            </td>
                            <td>{{ $questao->materia->nome ?? '—' }}</td>
                            <td>{{ $questao->assunto->nome ?? '—' }}</td>
                            <td>{{ Str::limit(strip_tags($questao->enunciado), 90) }}</td>
                            <td class="text-end">
                                <a
                                    href="{{ route('admin.questoes.edit', ['id' => $questao->id, 'voltar_para_prova' => 1]) }}"
                                    class="btn btn-outline-primary btn-sm"
                                    aria-label="Editar questão {{ $questao->numero ?? $questao->id }}"
                                >
                                    <i class="fas fa-pen-to-square me-1" aria-hidden="true"></i>
                                    Editar questão
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($questoes->hasPages())
            <div class="card-footer d-flex justify-content-center">
                {{ $questoes->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
</div>
@endsection
