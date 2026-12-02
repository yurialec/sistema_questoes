<?php

namespace Tests\Feature;

use App\Models\Ano;
use App\Models\Banca;
use App\Models\Cargo;
use App\Models\Orgao;
use App\Models\Questao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminProvaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_the_provas_registration_form(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->get(route('admin.provas.cadastrar'))
            ->assertOk()
            ->assertSee('type="file"', false);
    }

    public function test_admin_can_upload_a_json_prova_and_see_it_in_the_index(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $response = $this->actingAs($admin)
            ->post(route('admin.provas.store'), [
                'arquivo' => UploadedFile::fake()->createWithContent(
                    'prova.json',
                    json_encode([
                        $this->bloco('Português', 'PROVA-PT-01'),
                        $this->bloco('Informática', 'PROVA-INF-01'),
                    ], JSON_THROW_ON_ERROR)
                ),
            ]);

        $response->assertRedirect(route('admin.provas.index'));
        $this->assertDatabaseCount('questoes', 2);

        $this->get(route('admin.provas.index'))
            ->assertOk()
            ->assertSeeText('Analista Judiciário')
            ->assertSeeText('2');
    }

    public function test_admin_menu_links_to_provas_index_and_does_not_show_question_management(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.provas.index'))
            ->assertOk()
            ->assertSee('href="'.route('admin.provas.index').'"', false)
            ->assertSeeText('Provas')
            ->assertDontSeeText('Editar questões')
            ->assertDontSeeText('Cadastrar provas');
    }

    public function test_admin_can_open_a_prova_and_see_its_questions_for_editing(): void
    {
        $admin = $this->admin();
        $this->importarProva($admin);

        $questao = Questao::query()->firstOrFail();
        $rotaEdicao = route('admin.provas.edit', [
            'cargo' => $questao->cargo_id,
            'ano' => $questao->ano_id,
            'banca' => $questao->banca_id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.provas.index'))
            ->assertOk()
            ->assertSee('href="'.$rotaEdicao.'"', false);

        $this->get($rotaEdicao)
            ->assertOk()
            ->assertSeeText('Editar prova')
            ->assertSeeText('PROVA-PT-01')
            ->assertSeeText('PROVA-INF-01')
            ->assertSee(route('admin.questoes.edit', [
                'id' => $questao->id,
                'voltar_para_prova' => 1,
            ]), false);
    }

    public function test_admin_can_update_the_information_for_every_question_in_a_prova(): void
    {
        $admin = $this->admin();
        $this->importarProva($admin);

        $questaoOriginal = Questao::query()->firstOrFail();
        $orgao = Orgao::query()->create(['nome' => 'Novo Órgão']);
        $cargo = Cargo::query()->create([
            'orgao_id' => $orgao->id,
            'nome' => 'Novo Cargo',
        ]);
        $ano = Ano::query()->create(['ano' => 2027]);
        $banca = Banca::query()->create(['nome' => 'Nova Banca']);

        $response = $this->actingAs($admin)
            ->put(route('admin.provas.update', [
                'cargo' => $questaoOriginal->cargo_id,
                'ano' => $questaoOriginal->ano_id,
                'banca' => $questaoOriginal->banca_id,
            ]), [
                'cargo_id' => $cargo->id,
                'ano_id' => $ano->id,
                'banca_id' => $banca->id,
            ]);

        $response->assertRedirect(route('admin.provas.edit', [
            'cargo' => $cargo->id,
            'ano' => $ano->id,
            'banca' => $banca->id,
        ]));

        $this->assertSame(2, Questao::query()
            ->where('cargo_id', $cargo->id)
            ->where('ano_id', $ano->id)
            ->where('banca_id', $banca->id)
            ->count());
    }

    public function test_updating_a_prova_does_not_merge_it_with_an_existing_prova(): void
    {
        $admin = $this->admin();
        $this->importarProva($admin);

        $questaoOriginal = Questao::query()->firstOrFail();
        $this->actingAs($admin)->post(route('admin.provas.store'), [
            'arquivo' => UploadedFile::fake()->createWithContent(
                'outra-prova.json',
                json_encode([$this->bloco('Direito', 'OUTRA-PROVA-01', 2025)], JSON_THROW_ON_ERROR)
            ),
        ])->assertRedirect(route('admin.provas.index'));

        $outraProva = Questao::query()->where('codigo', 'OUTRA-PROVA-01')->firstOrFail();

        $this->actingAs($admin)
            ->from(route('admin.provas.edit', [
                'cargo' => $questaoOriginal->cargo_id,
                'ano' => $questaoOriginal->ano_id,
                'banca' => $questaoOriginal->banca_id,
            ]))
            ->put(route('admin.provas.update', [
                'cargo' => $questaoOriginal->cargo_id,
                'ano' => $questaoOriginal->ano_id,
                'banca' => $questaoOriginal->banca_id,
            ]), [
                'cargo_id' => $outraProva->cargo_id,
                'ano_id' => $outraProva->ano_id,
                'banca_id' => $outraProva->banca_id,
            ])
            ->assertSessionHasErrors('cargo_id');

        $this->assertSame(2, Questao::query()
            ->where('cargo_id', $questaoOriginal->cargo_id)
            ->where('ano_id', $questaoOriginal->ano_id)
            ->where('banca_id', $questaoOriginal->banca_id)
            ->count());
    }

    public function test_regular_user_cannot_edit_a_prova(): void
    {
        $admin = $this->admin();
        $this->importarProva($admin);

        $questao = Questao::query()->firstOrFail();
        $user = User::factory()->create();
        $parametros = [
            'cargo' => $questao->cargo_id,
            'ano' => $questao->ano_id,
            'banca' => $questao->banca_id,
        ];

        $this->actingAs($user)
            ->get(route('admin.provas.edit', $parametros))
            ->assertRedirect(route('dashboard'));

        $this->put(route('admin.provas.update', $parametros), [
            'cargo_id' => $questao->cargo_id,
            'ano_id' => $questao->ano_id,
            'banca_id' => $questao->banca_id,
        ])->assertRedirect(route('dashboard'));
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    private function importarProva(User $admin): void
    {
        $this->actingAs($admin)
            ->post(route('admin.provas.store'), [
                'arquivo' => UploadedFile::fake()->createWithContent(
                    'prova.json',
                    json_encode([
                        $this->bloco('Português', 'PROVA-PT-01'),
                        $this->bloco('Informática', 'PROVA-INF-01'),
                    ], JSON_THROW_ON_ERROR)
                ),
            ])
            ->assertRedirect(route('admin.provas.index'));
    }

    private function bloco(string $materia, string $codigo, int $ano = 2026): array
    {
        return [
            'orgao' => 'Tribunal de Teste',
            'banca' => 'Banca Teste',
            'ano' => $ano,
            'cargo' => 'Analista Judiciário',
            'materia' => $materia,
            'tipo_materia' => 'basica',
            'questoes' => [
                [
                    'codigo' => $codigo,
                    'assunto' => 'Conhecimentos gerais',
                    'enunciado' => 'Enunciado de teste',
                    'gabarito' => 'A',
                    'alternativas' => [
                        ['letra' => 'A', 'descricao' => 'Alternativa correta'],
                        ['letra' => 'B', 'descricao' => 'Alternativa incorreta'],
                    ],
                ],
            ],
        ];
    }
}
