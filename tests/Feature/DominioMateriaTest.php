<?php

namespace Tests\Feature;

use App\Models\Alternativa;
use App\Models\Cargo;
use App\Models\DominioMateria;
use App\Models\HistoricoResposta;
use App\Models\Materia;
use App\Models\Orgao;
use App\Models\Questao;
use App\Models\User;
use App\Services\DominioMateriaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DominioMateriaTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_start_tracking_a_subject_with_their_existing_history(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $materia = Materia::create(['nome' => 'Direito Constitucional', 'tipo' => 'basica']);
        [$questao, $alternativa] = $this->createQuestion($materia, 'DM-001');
        $this->createQuestion($materia, 'DM-002');

        HistoricoResposta::create([
            'user_id' => $user->id,
            'questao_id' => $questao->id,
            'alternativa_id' => $alternativa->id,
            'acertou' => true,
            'respondido_em' => now(),
        ]);
        HistoricoResposta::create([
            'user_id' => $user->id,
            'questao_id' => $questao->id,
            'alternativa_id' => $alternativa->id,
            'acertou' => false,
            'respondido_em' => now(),
        ]);
        HistoricoResposta::create([
            'user_id' => $otherUser->id,
            'questao_id' => $questao->id,
            'alternativa_id' => $alternativa->id,
            'acertou' => true,
            'respondido_em' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('dashboard.dominio-materias.store'), [
                'materias' => [$materia->id],
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success', 'Matérias adicionadas ao acompanhamento.');

        $this->assertDatabaseHas('dominio_materias', [
            'user_id' => $user->id,
            'materia_id' => $materia->id,
            'qtd_acertos' => 1,
            'qtd_erros' => 1,
            'total_questoes_materia' => 2,
        ]);
    }

    public function test_subject_selection_is_required_and_must_not_contain_duplicates(): void
    {
        $user = User::factory()->create();
        $materia = Materia::create(['nome' => 'Português', 'tipo' => 'basica']);

        $this->actingAs($user)
            ->from(route('dashboard'))
            ->post(route('dashboard.dominio-materias.store'), ['materias' => []])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('materias');

        $this->actingAs($user)
            ->from(route('dashboard'))
            ->post(route('dashboard.dominio-materias.store'), [
                'materias' => [$materia->id, $materia->id],
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('materias.0');

        $this->assertDatabaseCount('dominio_materias', 0);
    }

    public function test_service_updates_only_a_subject_already_tracked_by_the_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $materia = Materia::create(['nome' => 'Informática', 'tipo' => 'especifica']);
        [$questao] = $this->createQuestion($materia, 'DM-003');
        $this->createQuestion($materia, 'DM-004');

        $dominio = DominioMateria::create([
            'user_id' => $user->id,
            'materia_id' => $materia->id,
            'total_questoes_materia' => 0,
        ]);

        $service = app(DominioMateriaService::class);
        $service->registrarResposta($user->id, $questao, true);
        $service->registrarResposta($user->id, $questao, false);
        $service->registrarResposta($otherUser->id, $questao, true);

        $dominio->refresh();

        $this->assertSame(1, $dominio->qtd_acertos);
        $this->assertSame(1, $dominio->qtd_erros);
        $this->assertSame(2, $dominio->total_questoes_materia);
        $this->assertDatabaseMissing('dominio_materias', [
            'user_id' => $otherUser->id,
            'materia_id' => $materia->id,
        ]);
    }

    public function test_answering_a_question_updates_the_tracked_subject_domain(): void
    {
        $user = User::factory()->create();
        $materia = Materia::create(['nome' => 'Raciocínio Lógico', 'tipo' => 'basica']);
        [, $alternativa] = $this->createQuestion($materia, 'DM-005');
        DominioMateria::create([
            'user_id' => $user->id,
            'materia_id' => $materia->id,
        ]);

        $this->actingAs($user)
            ->post(route('questao.verificar'), [
                'alternativa_id' => $alternativa->id,
                'url_retorno' => '/dashboard',
            ])
            ->assertRedirect('/dashboard');

        $this->assertDatabaseHas('dominio_materias', [
            'user_id' => $user->id,
            'materia_id' => $materia->id,
            'qtd_acertos' => 1,
            'qtd_erros' => 0,
            'total_questoes_materia' => 1,
        ]);
    }

    public function test_dashboard_displays_the_subject_domain_and_synchronizes_its_question_total(): void
    {
        $user = User::factory()->create();
        $materia = Materia::create(['nome' => 'Contabilidade', 'tipo' => 'especifica']);
        $this->createQuestion($materia, 'DM-006');
        $dominio = DominioMateria::create([
            'user_id' => $user->id,
            'materia_id' => $materia->id,
            'total_questoes_materia' => 0,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Domínio da matéria')
            ->assertSee('Contabilidade');

        $this->assertSame(1, $dominio->refresh()->total_questoes_materia);
    }

    public function test_reset_clears_only_the_authenticated_users_subject_domain_statistics(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $materia = Materia::create(['nome' => 'Economia', 'tipo' => 'especifica']);
        $userDomain = DominioMateria::create([
            'user_id' => $user->id,
            'materia_id' => $materia->id,
            'qtd_acertos' => 4,
            'qtd_erros' => 2,
        ]);
        $otherUserDomain = DominioMateria::create([
            'user_id' => $otherUser->id,
            'materia_id' => $materia->id,
            'qtd_acertos' => 3,
            'qtd_erros' => 1,
        ]);

        $this->actingAs($user)
            ->from('/dashboard')
            ->post('/dashboard/resetar')
            ->assertRedirect('/dashboard');

        $userDomain->refresh();
        $otherUserDomain->refresh();

        $this->assertSame(0, $userDomain->qtd_acertos);
        $this->assertSame(0, $userDomain->qtd_erros);
        $this->assertSame(3, $otherUserDomain->qtd_acertos);
        $this->assertSame(1, $otherUserDomain->qtd_erros);
    }

    public function test_user_can_delete_their_subject_domain(): void
    {
        $user = User::factory()->create();
        $materia = Materia::create(['nome' => 'Matemática', 'tipo' => 'basica']);
        $dominio = DominioMateria::create([
            'user_id' => $user->id,
            'materia_id' => $materia->id,
        ]);

        $this->actingAs($user)
            ->from('/dashboard')
            ->delete(route('dashboard.dominio-materias.destroy', $dominio))
            ->assertRedirect('/dashboard')
            ->assertSessionHas('success', 'Domínio da matéria excluído com sucesso!');

        $this->assertDatabaseMissing('dominio_materias', ['id' => $dominio->id]);
    }

    public function test_user_cannot_delete_another_users_subject_domain(): void
    {
        $owner = User::factory()->create();
        $user = User::factory()->create();
        $materia = Materia::create(['nome' => 'Administração', 'tipo' => 'especifica']);
        $dominio = DominioMateria::create([
            'user_id' => $owner->id,
            'materia_id' => $materia->id,
        ]);

        $this->actingAs($user)
            ->delete(route('dashboard.dominio-materias.destroy', $dominio))
            ->assertForbidden();

        $this->assertDatabaseHas('dominio_materias', ['id' => $dominio->id]);
    }

    public function test_domain_percentage_uses_the_balance_and_is_limited_between_zero_and_one_hundred(): void
    {
        $dominio = new DominioMateria([
            'qtd_acertos' => 3,
            'qtd_erros' => 1,
            'total_questoes_materia' => 4,
        ]);

        $this->assertSame(50, $dominio->porcentagemDominio());

        $dominio->fill(['qtd_acertos' => 1, 'qtd_erros' => 3]);
        $this->assertSame(0, $dominio->porcentagemDominio());

        $dominio->fill(['qtd_acertos' => 8, 'qtd_erros' => 0]);
        $this->assertSame(100, $dominio->porcentagemDominio());

        $dominio->fill(['total_questoes_materia' => 0]);
        $this->assertSame(0, $dominio->porcentagemDominio());
    }

    /**
     * @return array{Questao, Alternativa}
     */
    private function createQuestion(Materia $materia, string $codigo): array
    {
        $orgao = Orgao::firstOrCreate(['nome' => 'Órgão de teste']);
        $cargo = Cargo::firstOrCreate([
            'orgao_id' => $orgao->id,
            'nome' => 'Cargo de teste',
        ]);
        $questao = Questao::create([
            'codigo' => $codigo,
            'cargo_id' => $cargo->id,
            'materia_id' => $materia->id,
            'enunciado' => 'Enunciado de teste',
        ]);
        $alternativa = Alternativa::create([
            'questao_id' => $questao->id,
            'letra' => 'A',
            'descricao' => 'Alternativa de teste',
            'correta' => true,
        ]);

        return [$questao, $alternativa];
    }
}
