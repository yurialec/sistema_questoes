@php
    $usuarioAtual = auth()->user();
    $nomeUsuario = $usuarioAtual->name ?: 'Minha conta';
@endphp

<nav class="navbar navbar-expand-lg bg-body-tertiary border-bottom sticky-top" id="mainNavigation" aria-label="Navegação principal">
    <div class="container-fluid px-3 px-lg-4">
        <a href="{{ route('dashboard') }}" class="navbar-brand fw-semibold" aria-label="Sistema de Questões — ir para o dashboard">
            <i class="fa-solid fa-house"></i>
        </a>
        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Alternar navegação">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">

            {{-- Navegação Principal --}}
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('responder') ? 'active' : '' }}" href="{{ route('responder') }}" @if(request()->routeIs('responder')) aria-current="page" @endif>
                        Responder
                    </a>
                </li>

                {{-- Dropdown Relatórios --}}
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle {{ request()->routeIs('dashboard.desempenho-materia', 'relatorios.curva') ? 'active' : '' }}"
                       href="#"
                       role="button"
                       data-bs-toggle="dropdown"
                       aria-expanded="false">
                        Relatórios
                    </a>

                    <ul class="dropdown-menu">
                        <li>
                            <a class="dropdown-item {{ request()->routeIs('dashboard.desempenho-materia') ? 'active' : '' }}"
                               href="{{ route('dashboard.desempenho-materia') }}"
                               @if(request()->routeIs('dashboard.desempenho-materia')) aria-current="page" @endif>
                                Desempenho
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item {{ request()->routeIs('relatorios.curva') ? 'active' : '' }}"
                               href="{{ route('relatorios.curva') }}"
                               @if(request()->routeIs('relatorios.curva')) aria-current="page" @endif>
                                Curva de Aprendizagem
                            </a>
                        </li>
                    </ul>
                </li>

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('caderno-erros.index') ? 'active' : '' }}" href="{{ route('caderno-erros.index') }}" @if(request()->routeIs('caderno-erros.index')) aria-current="page" @endif>
                        Caderno de Erros
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('simulados.*') ? 'active' : '' }}" href="{{ route('simulados.index') }}" @if(request()->routeIs('simulados.*')) aria-current="page" @endif>
                        Simulados
                    </a>
                </li>

                @if($usuarioAtual->is_admin)
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-warning {{ request()->routeIs('admin.*') ? 'active' : '' }}"
                           href="#"
                           role="button"
                           data-bs-toggle="dropdown"
                           aria-expanded="false">
                            Admin
                        </a>

                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item {{ request()->routeIs('admin.provas.*') ? 'active' : '' }}"
                                   href="{{ route('admin.provas.index') }}"
                                   @if(request()->routeIs('admin.provas.*')) aria-current="page" @endif>
                                    Provas
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

            </ul>

            {{-- Menu do Usuário --}}
            <ul class="navbar-nav ms-lg-auto">
                <li class="nav-item dropdown">
                    <button class="nav-link dropdown-toggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            aria-label="Abrir menu da conta de {{ $nomeUsuario }}">
                        {{ $nomeUsuario }}
                    </button>

                    <ul class="dropdown-menu dropdown-menu-lg-end">
                        <li><h6 class="dropdown-header">{{ $usuarioAtual->is_admin ? 'Administrador' : 'Estudante' }}</h6></li>
                        <li><span class="dropdown-item-text small text-body-secondary">{{ $usuarioAtual->email }}</span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item {{ request()->routeIs('profile.edit') ? 'active' : '' }}"
                               href="{{ route('profile.edit') }}"
                               @if(request()->routeIs('profile.edit')) aria-current="page" @endif>
                                Meu Perfil
                            </a>
                        </li>
                        <li>
                            <form action="{{ url('/dashboard/resetar') }}"
                                  method="POST"
                                  onsubmit="return confirm('Tem certeza que deseja zerar todas as estatísticas? Esta ação não pode ser desfeita.');">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">Zerar Estatísticas</button>
                            </form>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">Sair</button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>

        </div>
    </div>
</nav>

<!-- Modal Meta de Aprovação -->
<div class="modal fade"
     id="modalMetaAprovacao"
     tabindex="-1"
     aria-labelledby="modalMetaAprovacaoTitulo"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">

        <form action="{{ route('metas-aprovacao.store') }}"
              method="POST"
              class="w-100">
            @csrf

            <div class="modal-content">

                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-semibold" id="modalMetaAprovacaoTitulo">
                        Definir Meta de Aprovação
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Fechar">
                    </button>
                </div>

                <div class="modal-body pt-2">

                    <p class="text-body-secondary small mb-3">
                        Selecione um cargo ou uma banca. O sistema criará
                        automaticamente um filtro e acompanhará seu
                        progresso até a aprovação.
                    </p>

                    @php
                        $tipoMetaSelecionado = old('tipo_meta', 'cargo');
                    @endphp

                    <div class="mb-3">
                        <div class="form-label small fw-semibold text-uppercase text-body-secondary">
                            Tipo da meta
                        </div>

                        <div class="btn-group w-100" role="group" aria-label="Tipo da meta de aprovação">
                            <input class="btn-check"
                                   type="radio"
                                   name="tipo_meta"
                                   id="tipoMetaCargo"
                                   value="cargo"
                                   autocomplete="off"
                                   @checked($tipoMetaSelecionado === 'cargo')>
                            <label class="btn btn-outline-primary" for="tipoMetaCargo">
                                <i class="fa-solid fa-briefcase me-1" aria-hidden="true"></i>Cargo
                            </label>

                            <input class="btn-check"
                                   type="radio"
                                   name="tipo_meta"
                                   id="tipoMetaBanca"
                                   value="banca"
                                   autocomplete="off"
                                   @checked($tipoMetaSelecionado === 'banca')>
                            <label class="btn btn-outline-primary" for="tipoMetaBanca">
                                <i class="fa-solid fa-building-columns me-1" aria-hidden="true"></i>Banca
                            </label>
                        </div>

                        @error('tipo_meta')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3 {{ $tipoMetaSelecionado === 'cargo' ? '' : 'd-none' }}"
                         id="metaCargoGrupo">
                        <label class="form-label small fw-semibold text-uppercase text-body-secondary"
                               for="metaCargo">
                            Cargo
                        </label>

                        <select class="form-select @error('cargo_id') is-invalid @enderror"
                                id="metaCargo"
                                name="cargo_id"
                                @disabled($tipoMetaSelecionado !== 'cargo')
                                @if($tipoMetaSelecionado === 'cargo') required @endif>

                            <option value="" disabled @selected(!old('cargo_id'))>
                                Selecione um cargo
                            </option>

                            @foreach (\App\Models\Cargo::orderBy('nome')->get() as $cargo)
                                <option value="{{ $cargo->id }}" @selected((string) old('cargo_id') === (string) $cargo->id)>
                                    {{ $cargo->nome }}
                                </option>
                            @endforeach

                        </select>

                        @error('cargo_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3 {{ $tipoMetaSelecionado === 'banca' ? '' : 'd-none' }}"
                         id="metaBancaGrupo">
                        <label class="form-label small fw-semibold text-uppercase text-body-secondary"
                               for="metaBanca">
                            Banca
                        </label>

                        <select class="form-select @error('banca_id') is-invalid @enderror"
                                id="metaBanca"
                                name="banca_id"
                                @disabled($tipoMetaSelecionado !== 'banca')
                                @if($tipoMetaSelecionado === 'banca') required @endif>

                            <option value="" disabled @selected(!old('banca_id'))>
                                Selecione uma banca
                            </option>

                            @foreach (\App\Models\Banca::orderBy('nome')->get() as $banca)
                                <option value="{{ $banca->id }}" @selected((string) old('banca_id') === (string) $banca->id)>
                                    {{ $banca->nome }}
                                </option>
                            @endforeach

                        </select>

                        @error('banca_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">

                        <div class="form-label small fw-semibold text-uppercase text-body-secondary d-flex justify-content-between align-items-center gap-2">
                            <span>Anos de referência</span>

                            <button type="button"
                                    class="btn btn-link btn-sm p-0 text-decoration-none"
                                    id="toggleAnos">
                                Marcar/Desmarcar
                            </button>
                        </div>

                        <div class="border rounded p-2"
                             aria-describedby="metaAnosAjuda">

                            @forelse (\App\Models\Ano::orderBy('ano', 'desc')->get() as $ano)

                                <div class="form-check py-1">

                                    <input class="form-check-input ano-checkbox"
                                           type="checkbox"
                                           name="anos[]"
                                           value="{{ $ano->id }}"
                                           id="ano-{{ $ano->id }}"
                                           @checked(in_array((string) $ano->id, array_map('strval', (array) old('anos', [])), true))>

                                    <label class="form-check-label small"
                                           for="ano-{{ $ano->id }}">
                                        {{ $ano->ano }}
                                    </label>

                                </div>

                            @empty

                                <p class="text-body-secondary small mb-0">
                                    Nenhum ano cadastrado.
                                </p>

                            @endforelse

                        </div>

                        <small class="text-body-secondary d-block mt-1" id="metaAnosAjuda">
                            Se nenhum for marcado, considera todos os anos.
                        </small>

                        @error('anos')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror

                        @error('anos.*')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror

                    </div>
                </div>

                <div class="modal-footer border-0 pt-0">

                    <button type="button"
                            class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">
                        Cancelar
                    </button>

                    <button type="submit"
                            class="btn btn-primary d-inline-flex align-items-center justify-content-center gap-2">
                        Criar Meta
                    </button>

                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {

    /* Alternar o alvo da meta entre cargo e banca */
    const tipoMetaInputs = document.querySelectorAll('input[name="tipo_meta"]');
    const metaCargoGrupo = document.getElementById('metaCargoGrupo');
    const metaBancaGrupo = document.getElementById('metaBancaGrupo');
    const metaCargo = document.getElementById('metaCargo');
    const metaBanca = document.getElementById('metaBanca');

    const atualizarTipoMeta = () => {
        const tipoSelecionado = document.querySelector('input[name="tipo_meta"]:checked')?.value ?? 'cargo';
        const porCargo = tipoSelecionado === 'cargo';

        metaCargoGrupo?.classList.toggle('d-none', !porCargo);
        metaBancaGrupo?.classList.toggle('d-none', porCargo);

        if (metaCargo) {
            metaCargo.disabled = !porCargo;
            metaCargo.required = porCargo;
        }

        if (metaBanca) {
            metaBanca.disabled = porCargo;
            metaBanca.required = !porCargo;
        }
    };

    tipoMetaInputs.forEach(input => input.addEventListener('change', atualizarTipoMeta));
    atualizarTipoMeta();

    @if($errors->hasAny(['tipo_meta', 'cargo_id', 'banca_id', 'anos', 'anos.*']))
        const modalMeta = document.getElementById('modalMetaAprovacao');
        if (modalMeta && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(modalMeta).show();
        }
    @endif

    /* Marcar/Desmarcar anos */
    const btn = document.getElementById('toggleAnos');

    if (btn) {
        btn.addEventListener('click', () => {
            const checks = document.querySelectorAll('.ano-checkbox');

            const allChecked = [...checks].every(c => c.checked);

            checks.forEach(c => {
                c.checked = !allChecked;
            });
        });
    }

    /* Fechar navbar mobile ao clicar em links */
    const navbar = document.getElementById('mainNavbar');

    if (navbar && typeof bootstrap !== 'undefined') {

        navbar.querySelectorAll('a.nav-link, a.dropdown-item').forEach(link => {

            link.addEventListener('click', () => {

                if (window.innerWidth >= 992) return;

                if (link.hasAttribute('data-bs-toggle')) return;

                if (!navbar.classList.contains('show')) return;

                const collapse = bootstrap.Collapse.getOrCreateInstance(
                    navbar,
                    { toggle: false }
                );

                collapse.hide();
            });

        });
    }

});
</script>
@endpush
