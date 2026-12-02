<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const NOME_CANONICO = 'Tecnologia da Informação';

    private const ALIASES = [
        'Tecnologia da Informação',
        'Conhecimentos Específicos',
        'Conhecimentos Específicos - Arquitetura e Infraestrutura',
        'Conhecimentos Específicos - Banco de Dados e Programação',
        'Conhecimentos Específicos - Desenvolvimento e Arquitetura',
        'Conhecimentos Específicos - Governança, Segurança e Gestão',
    ];

    public function up(): void
    {
        DB::transaction(function () {
            $chavesAceitas = collect(self::ALIASES)
                ->map(fn (string $nome) => $this->normalizar($nome))
                ->flip();

            $materias = DB::table('materias')
                ->select(['id', 'nome'])
                ->lockForUpdate()
                ->get()
                ->filter(fn (object $materia) => $chavesAceitas->has($this->normalizar($materia->nome)))
                ->sortBy('id')
                ->values();

            if ($materias->isEmpty()) {
                return;
            }

            $materiaCanonicaId = (int) $materias->first()->id;
            $materiasDuplicadasIds = $materias
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->reject(fn (int $id) => $id === $materiaCanonicaId)
                ->values()
                ->all();

            DB::table('materias')
                ->where('id', $materiaCanonicaId)
                ->update([
                    'nome' => self::NOME_CANONICO,
                    'tipo' => 'especifica',
                ]);

            if ($materiasDuplicadasIds === []) {
                return;
            }

            $assuntosSubstituidos = $this->consolidarAssuntos(
                $materiaCanonicaId,
                $materias->pluck('id')->map(fn ($id) => (int) $id)->all()
            );

            DB::table('questoes')
                ->whereIn('materia_id', $materiasDuplicadasIds)
                ->update(['materia_id' => $materiaCanonicaId]);

            if (Schema::hasTable('simulado_questoes')) {
                DB::table('simulado_questoes')
                    ->whereIn('materia_id', $materiasDuplicadasIds)
                    ->update(['materia_id' => $materiaCanonicaId]);
            }

            $this->consolidarGruposEstudo($materiaCanonicaId, $materiasDuplicadasIds);
            $this->consolidarEstatisticas($materiaCanonicaId, $materiasDuplicadasIds);

            $materiasSubstituidas = array_fill_keys(
                $materiasDuplicadasIds,
                $materiaCanonicaId
            );

            $this->atualizarFiltrosJson(
                'filtros_salvos',
                $materiasSubstituidas,
                $assuntosSubstituidos
            );
            $this->atualizarFiltrosJson(
                'simulados',
                $materiasSubstituidas,
                $assuntosSubstituidos
            );

            $this->garantirAusenciaDeReferencias($materiasDuplicadasIds);

            DB::table('materias')
                ->whereIn('id', $materiasDuplicadasIds)
                ->delete();
        });
    }

    public function down(): void
    {
        // A consolidação não pode ser revertida sem recriar IDs e vínculos artificiais.
    }

    private function consolidarAssuntos(int $materiaCanonicaId, array $materiasIds): array
    {
        $assuntosMantidos = [];
        $assuntosSubstituidos = [];

        $assuntos = DB::table('assuntos')
            ->select(['id', 'materia_id', 'grupo_assunto_id', 'nome'])
            ->whereIn('materia_id', $materiasIds)
            ->orderBy('id')
            ->get()
            ->sortBy(fn (object $assunto) => (int) $assunto->materia_id === $materiaCanonicaId ? 0 : 1)
            ->values();

        foreach ($assuntos as $assunto) {
            $chave = $this->normalizar($assunto->nome).'|'.($assunto->grupo_assunto_id ?? 'sem-grupo');
            $assuntoId = (int) $assunto->id;

            if (! isset($assuntosMantidos[$chave])) {
                $assuntosMantidos[$chave] = $assuntoId;

                if ((int) $assunto->materia_id !== $materiaCanonicaId) {
                    DB::table('assuntos')
                        ->where('id', $assuntoId)
                        ->update(['materia_id' => $materiaCanonicaId]);
                }

                continue;
            }

            $assuntoCanonicoId = $assuntosMantidos[$chave];

            DB::table('questoes')
                ->where('assunto_id', $assuntoId)
                ->update(['assunto_id' => $assuntoCanonicoId]);

            $assuntosSubstituidos[$assuntoId] = $assuntoCanonicoId;

            DB::table('assuntos')
                ->where('id', $assuntoId)
                ->delete();
        }

        return $assuntosSubstituidos;
    }

    private function consolidarGruposEstudo(int $materiaCanonicaId, array $materiasDuplicadasIds): void
    {
        if (! Schema::hasTable('grupo_materia')) {
            return;
        }

        $vinculos = DB::table('grupo_materia')
            ->whereIn('materia_id', $materiasDuplicadasIds)
            ->orderBy('id')
            ->get(['id', 'grupo_id']);

        foreach ($vinculos as $vinculo) {
            $vinculoCanonicoExiste = DB::table('grupo_materia')
                ->where('grupo_id', $vinculo->grupo_id)
                ->where('materia_id', $materiaCanonicaId)
                ->exists();

            if ($vinculoCanonicoExiste) {
                DB::table('grupo_materia')->where('id', $vinculo->id)->delete();

                continue;
            }

            DB::table('grupo_materia')
                ->where('id', $vinculo->id)
                ->update(['materia_id' => $materiaCanonicaId]);
        }
    }

    private function consolidarEstatisticas(int $materiaCanonicaId, array $materiasDuplicadasIds): void
    {
        if (Schema::hasTable('estatisticas')) {
            DB::table('estatisticas')
                ->whereIn('materia_id', $materiasDuplicadasIds)
                ->update(['materia_id' => $materiaCanonicaId]);
        }

        if (! Schema::hasTable('estatisticas_usuario')) {
            return;
        }

        $estatisticas = DB::table('estatisticas_usuario')
            ->whereIn('materia_id', $materiasDuplicadasIds)
            ->orderBy('id')
            ->get();

        foreach ($estatisticas as $estatistica) {
            $canonica = DB::table('estatisticas_usuario')
                ->where('user_id', $estatistica->user_id)
                ->where('materia_id', $materiaCanonicaId)
                ->first();

            if ($canonica) {
                DB::table('estatisticas_usuario')
                    ->where('id', $canonica->id)
                    ->update([
                        'acertos' => (int) $canonica->acertos + (int) $estatistica->acertos,
                        'erros' => (int) $canonica->erros + (int) $estatistica->erros,
                        'updated_at' => now(),
                    ]);

                DB::table('estatisticas_usuario')->where('id', $estatistica->id)->delete();

                continue;
            }

            DB::table('estatisticas_usuario')
                ->where('id', $estatistica->id)
                ->update(['materia_id' => $materiaCanonicaId]);
        }
    }

    private function atualizarFiltrosJson(
        string $tabela,
        array $materiasSubstituidas,
        array $assuntosSubstituidos
    ): void {
        if (! Schema::hasTable($tabela) || ! Schema::hasColumn($tabela, 'filtros')) {
            return;
        }

        DB::table($tabela)
            ->select(['id', 'filtros'])
            ->whereNotNull('filtros')
            ->orderBy('id')
            ->chunkById(100, function ($registros) use ($tabela, $materiasSubstituidas, $assuntosSubstituidos) {
                foreach ($registros as $registro) {
                    $filtros = json_decode($registro->filtros, true, 512, JSON_THROW_ON_ERROR);

                    if (! is_array($filtros)) {
                        continue;
                    }

                    $filtrosOriginais = $filtros;

                    if (array_key_exists('materia_id', $filtros)) {
                        $filtros['materia_id'] = $this->substituirIds(
                            $filtros['materia_id'],
                            $materiasSubstituidas
                        );
                    }

                    if (array_key_exists('assunto_id', $filtros)) {
                        $filtros['assunto_id'] = $this->substituirIds(
                            $filtros['assunto_id'],
                            $assuntosSubstituidos
                        );
                    }

                    if ($filtros !== $filtrosOriginais) {
                        DB::table($tabela)
                            ->where('id', $registro->id)
                            ->update([
                                'filtros' => json_encode(
                                    $filtros,
                                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                                ),
                            ]);
                    }
                }
            });
    }

    private function substituirIds(mixed $valor, array $substituicoes): mixed
    {
        $eraArray = is_array($valor);
        $valores = $eraArray ? $valor : [$valor];
        $resultado = [];

        foreach ($valores as $id) {
            $idNumerico = (int) $id;
            $novoId = $substituicoes[$idNumerico] ?? $idNumerico;
            $novoId = is_string($id) ? (string) $novoId : $novoId;
            $resultado[(string) $novoId] = $novoId;
        }

        $resultado = array_values($resultado);

        return $eraArray ? $resultado : ($resultado[0] ?? $valor);
    }

    private function garantirAusenciaDeReferencias(array $materiasDuplicadasIds): void
    {
        $tabelas = [
            'questoes',
            'assuntos',
            'simulado_questoes',
            'grupo_materia',
            'estatisticas',
            'estatisticas_usuario',
        ];

        foreach ($tabelas as $tabela) {
            if (! Schema::hasTable($tabela) || ! Schema::hasColumn($tabela, 'materia_id')) {
                continue;
            }

            if (DB::table($tabela)->whereIn('materia_id', $materiasDuplicadasIds)->exists()) {
                throw new RuntimeException(
                    "A consolidação foi cancelada porque ainda existem referências em {$tabela}."
                );
            }
        }
    }

    private function normalizar(string $nome): string
    {
        return Str::lower(Str::ascii(Str::squish($nome)));
    }
};
