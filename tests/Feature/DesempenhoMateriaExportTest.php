<?php

namespace Tests\Feature;

use App\Models\Alternativa;
use App\Models\Assunto;
use App\Models\Cargo;
use App\Models\HistoricoResposta;
use App\Models\Materia;
use App\Models\Orgao;
use App\Models\Questao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesempenhoMateriaExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_requires_authentication(): void
    {
        $this->get(route('dashboard.desempenho-materia.exportar'))
            ->assertRedirect(route('login'));
    }

    public function test_report_page_shows_the_json_download_and_only_the_authenticated_users_performance(): void
    {
        [$user, $otherUser, $materia, $assunto, $questao, $alternativa] = $this->createPerformanceScenario();

        $this->createAnswer($user, $questao, $alternativa, true);
        $this->createAnswer($user, $questao, $alternativa, false);
        $this->createAnswer($otherUser, $questao, $alternativa, true);

        $this->actingAs($user)
            ->get(route('dashboard.desempenho-materia'))
            ->assertOk()
            ->assertSee('Baixar desempenho em JSON')
            ->assertSee(route('dashboard.desempenho-materia.exportar'))
            ->assertSee($materia->nome)
            ->assertSee($assunto->nome)
            ->assertSee('2 questões respondidas')
            ->assertDontSee('3 questões respondidas');
    }

    public function test_user_can_download_an_ai_friendly_json_with_only_their_performance(): void
    {
        [$user, $otherUser, $materia, $assunto, $questao, $alternativa] = $this->createPerformanceScenario();

        $this->createAnswer($user, $questao, $alternativa, true);
        $this->createAnswer($user, $questao, $alternativa, false);
        $this->createAnswer($otherUser, $questao, $alternativa, true);

        $response = $this->actingAs($user)
            ->get(route('dashboard.desempenho-materia.exportar'));

        $response
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json; charset=UTF-8')
            ->assertHeader(
                'Content-Disposition',
                'attachment; filename="desempenho-materia-'.now()->format('Y-m-d').'.json"'
            );

        $payload = json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('1.0', $payload['formato']['versao']);
        $this->assertSame('desempenho_por_materia_e_assunto', $payload['formato']['tipo']);
        $this->assertSame(1, $payload['resumo_geral']['materias_com_respostas']);
        $this->assertSame(2, $payload['resumo_geral']['total_respondidas']);
        $this->assertSame(1, $payload['resumo_geral']['total_acertos']);
        $this->assertSame(1, $payload['resumo_geral']['total_erros']);
        $this->assertSame(50, $payload['resumo_geral']['aproveitamento_percentual']);
        $this->assertSame($materia->nome, $payload['materias'][0]['nome']);
        $this->assertSame($assunto->nome, $payload['materias'][0]['assuntos'][0]['nome']);
        $this->assertSame(2, $payload['materias'][0]['assuntos'][0]['respondidas']);
        $this->assertStringNotContainsString($otherUser->email, $response->getContent());
    }

    /**
     * @return array{User, User, Materia, Assunto, Questao, Alternativa}
     */
    private function createPerformanceScenario(): array
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $materia = Materia::create([
            'nome' => 'Direito Constitucional',
            'tipo' => 'basica',
        ]);
        $assunto = Assunto::create([
            'materia_id' => $materia->id,
            'nome' => 'Direitos fundamentais',
        ]);
        $orgao = Orgao::create(['nome' => 'Órgão do relatório']);
        $cargo = Cargo::create([
            'orgao_id' => $orgao->id,
            'nome' => 'Cargo do relatório',
        ]);
        $questao = Questao::create([
            'codigo' => 'DESEMP-001',
            'cargo_id' => $cargo->id,
            'materia_id' => $materia->id,
            'assunto_id' => $assunto->id,
            'enunciado' => 'Questão usada no relatório de desempenho.',
        ]);
        $alternativa = Alternativa::create([
            'questao_id' => $questao->id,
            'letra' => 'A',
            'descricao' => 'Alternativa de teste',
            'correta' => true,
        ]);

        return [$user, $otherUser, $materia, $assunto, $questao, $alternativa];
    }

    private function createAnswer(
        User $user,
        Questao $questao,
        Alternativa $alternativa,
        bool $acertou
    ): void {
        HistoricoResposta::create([
            'user_id' => $user->id,
            'questao_id' => $questao->id,
            'alternativa_id' => $alternativa->id,
            'acertou' => $acertou,
            'respondido_em' => now(),
        ]);
    }
}
