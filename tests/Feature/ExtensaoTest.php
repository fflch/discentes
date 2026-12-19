<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\Endereco;
use App\Models\Extensao;
use App\Models\Site;
use App\Models\User;
use App\Services\ReplicadoExtensao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Cursos de cultura e extensão: o extensao:sync, a página automática e o filtro do admin */
class ExtensaoTest extends TestCase
{
    use RefreshDatabase;

    private function curso(string $nome, string $fim, ?array $papeis = null): array
    {
        return ['nome' => $nome, 'modalidade' => 'Difusão', 'a_distancia' => true, 'inicio' => '2021-03-01', 'fim' => $fim] + ($papeis ? ['papeis' => $papeis] : []);
    }

    private function alunos(): void
    {
        Aluno::forceCreate(['codpes' => 1111111, 'nome' => 'Ana Souza', 'email' => 'ana@usp.br', 'categoria' => Aluno::POS, 'nivel' => 'DO', 'programa' => 'Letras']);
        Aluno::forceCreate(['codpes' => 3333333, 'nome' => 'Carla Dias', 'email' => 'carla@usp.br', 'categoria' => Aluno::IC, 'programa' => 'Projeto']);
        Aluno::forceCreate(['codpes' => 2222222, 'nome' => 'Bruno Ex', 'categoria' => Aluno::POS, 'vinculo_perdido_em' => '2026-06-30 03:00:00']);
    }

    /** Simula o replicado; com $erro, a consulta falha no meio */
    private function replicado(array $ministrados, array $concluidos, bool $erro = false): void
    {
        $this->mock(ReplicadoExtensao::class, function (MockInterface $m) use ($ministrados, $concluidos, $erro) {
            $m->shouldReceive('ministrados')->andReturn($ministrados);
            $erro
                ? $m->shouldReceive('concluidos')->andThrow(new RuntimeException('Consulta incompleta.'))
                : $m->shouldReceive('concluidos')->andReturn($concluidos);
        });
    }

    public function test_sync_grava_ministrados_e_concluidos_e_apaga_quem_ficou_sem(): void
    {
        $this->alunos();
        $this->replicado(
            [1111111 => ['ministrando' => [], 'ministrados' => [$this->curso('Latim', '2024-06-30', ['Ministrante'])]]],
            [1111111 => [$this->curso('Inglês', '2022-02-04')], 3333333 => [$this->curso('Grego', '2023-07-01')]],
        );
        $this->artisan('extensao:sync')->assertSuccessful()->expectsOutputToContain('1 alunos ministraram cursos de extensão e 2 concluíram algum');

        $ana = Aluno::where('codpes', 1111111)->first()->extensao;
        $this->assertSame([1, 1], [$ana->total_ministrados, $ana->total_concluidos]);
        $this->assertSame('Latim', $ana->ministrados[0]['nome']);
        $this->assertSame(0, Aluno::where('codpes', 3333333)->first()->extensao->total_ministrados);
        $this->assertNull(Aluno::where('codpes', 2222222)->first()->extensao); // sem vínculo e sem site: fica de fora

        // no dia seguinte a Carla não tem mais nada: a linha sai
        $this->replicado([1111111 => ['ministrando' => [], 'ministrados' => [$this->curso('Latim', '2024-06-30', ['Ministrante'])]]], []);
        $this->artisan('extensao:sync')->assertSuccessful();
        $this->assertNull(Aluno::where('codpes', 3333333)->first()->extensao);
        $this->assertSame(0, Aluno::where('codpes', 1111111)->first()->extensao->total_concluidos);
    }

    public function test_sync_nao_altera_nada_se_o_replicado_falhar(): void
    {
        $this->alunos();
        $aluno = Aluno::where('codpes', 1111111)->first();
        Extensao::create(['aluno_id' => $aluno->id, 'ministrando' => [], 'ministrados' => [], 'concluidos' => [$this->curso('Inglês', '2022-02-04')],
            'total_ministrados' => 0, 'total_concluidos' => 1]);
        $this->replicado([], [], true);

        $this->artisan('extensao:sync')->assertFailed()->expectsOutputToContain('Nada foi alterado');
        $this->assertSame(1, $aluno->fresh()->extensao->total_concluidos);
    }

    public function test_sync_inclui_quem_perdeu_o_vinculo_mas_tem_site(): void
    {
        $this->alunos();
        Site::create(['codpes' => 2222222, 'nome' => 'Bruno Ex']);
        $this->replicado([2222222 => ['ministrando' => [], 'ministrados' => [$this->curso('Latim', '2024-06-30', ['Coordenação', 'Ministrante'])]]], []);

        $this->artisan('extensao:sync')->assertSuccessful();
        $this->assertSame(1, Aluno::where('codpes', 2222222)->first()->extensao->total_ministrados);
    }

    public function test_pagina_e_menu_so_com_dados(): void
    {
        $this->alunos();
        $aluno = Aluno::where('codpes', 1111111)->first();
        $site = Site::create(['codpes' => 1111111, 'nome' => 'Ana Souza']);
        Endereco::create(['slug' => 'ana', 'site_id' => $site->id, 'padrao' => true]);
        $site->paginas()->create(['titulo' => 'Sobre', 'slug' => 'sobre', 'conteudo' => '<p>Oi</p>']);

        // sem cursos, a página não existe e o item do menu não aparece
        $this->get('/ana/cursos-de-extensao')->assertNotFound();
        $this->get('/ana/sobre')->assertOk()->assertDontSee('Cursos de extensão');

        Extensao::create(['aluno_id' => $aluno->id, 'ministrando' => [$this->curso('Grego agora', '2099-01-01', ['Ministrante'])],
            'ministrados' => [$this->curso('Latim', '2024-06-30', ['Coordenação', 'Ministrante'])],
            'concluidos' => [$this->curso('Inglês', '2022-02-04')], 'total_ministrados' => 2, 'total_concluidos' => 1]);
        $this->get('/ana/sobre')->assertOk()->assertSee('href="'.route('site', ['ana', 'cursos-de-extensao']).'"', false);
        $this->get('/ana/cursos-de-extensao')->assertOk()
            ->assertSeeInOrder(['Cursos de extensão', 'Ministrando agora', 'Grego agora', 'Difusão · A distância · de 01/03/2021 a 01/01/2099 · Ministrante',
                'Cursos que ministrou', '2024', 'Latim', 'Difusão, a distância', 'Coordenação e Ministrante', 'Cursos que concluiu', '2022', 'Inglês']);

        // num bloco lateral, o resumo leva à página
        $site->update(['blocos_prontos' => [['tipo' => 'extensao', 'lado' => 'direita', 'ordem' => 1]]]);
        $this->get('/ana/sobre')->assertOk()->assertSeeInOrder(['bloco-pronto', 'Cursos de extensão', '1 curso que ministra agora', '1 curso ministrado', '1 curso concluído', 'Ver tudo'], false);
    }

    public function test_pagina_propria_com_o_mesmo_endereco_continua_valendo(): void
    {
        $this->alunos();
        $aluno = Aluno::where('codpes', 1111111)->first();
        $site = Site::create(['codpes' => 1111111, 'nome' => 'Ana Souza']);
        Endereco::create(['slug' => 'ana', 'site_id' => $site->id, 'padrao' => true]);
        $site->paginas()->create(['titulo' => 'Meus cursos', 'slug' => 'cursos-de-extensao', 'conteudo' => '<p>Escrito por mim</p>']);
        Extensao::create(['aluno_id' => $aluno->id, 'ministrando' => [], 'ministrados' => [], 'concluidos' => [$this->curso('Inglês', '2022-02-04')],
            'total_ministrados' => 0, 'total_concluidos' => 1]);

        $this->get('/ana/cursos-de-extensao')->assertOk()->assertSee('Escrito por mim')->assertDontSee('Cursos que concluiu');
    }

    public function test_filtro_e_coluna_no_admin(): void
    {
        $this->alunos();
        $ana = Aluno::where('codpes', 1111111)->first();
        $carla = Aluno::where('codpes', 3333333)->first();
        Extensao::create(['aluno_id' => $ana->id, 'ministrando' => [], 'ministrados' => [$this->curso('Latim', '2024-06-30', ['Ministrante'])],
            'concluidos' => [$this->curso('Inglês', '2022-02-04'), $this->curso('Grego', '2023-02-04')], 'total_ministrados' => 1, 'total_concluidos' => 2]);
        Extensao::create(['aluno_id' => $carla->id, 'ministrando' => [], 'ministrados' => [], 'concluidos' => [$this->curso('Grego', '2023-07-01')],
            'total_ministrados' => 0, 'total_concluidos' => 1]);

        config(['senhaunica.admins' => ['9999999']]);
        $admin = User::forceCreate(['name' => 'Admin', 'email' => 'admin@usp.br', 'password' => 'x', 'codpes' => 9999999]);
        $admin->criarPermissoesPadrao();
        $admin->givePermissionTo(Permission::where('guard_name', User::$hierarquiaNs)->where('name', 'admin')->first());
        $this->actingAs($admin);

        $this->get('/admin/alunos')->assertOk()
            ->assertSee('1 ministraram (50%)')->assertSee('2 concluíram algum com aprovação (100%)')
            ->assertSeeInOrder(['Ana Souza', 'Ministrou 1', 'concluiu 2', 'Carla Dias', 'concluiu 1']);
        $this->get('/admin/alunos?extensao=ministrou')->assertOk()->assertSee('Ana Souza')->assertDontSee('Carla Dias')
            ->assertSee('href="'.e(route('admin.alunos', ['extensao' => 'ministrou', 'csv' => 1])).'"', false);
        $this->get('/admin/alunos?extensao=concluiu&categoria=ic')->assertOk()->assertSee('Carla Dias')->assertDontSee('Ana Souza');
        $this->get('/admin/alunos?extensao=inventado')->assertOk()->assertSee('Ana Souza')->assertSee('Carla Dias');

        $csv = $this->get('/admin/alunos?csv=1')->assertOk()->streamedContent();
        $this->assertStringContainsString('"Cursos de extensão ministrados";"Cursos de extensão concluídos"', $csv);
        $this->assertMatchesRegularExpression('/1111111;"Ana Souza".*;1;2\r?\n/', $csv);
        $csv = $this->get('/admin/alunos?csv=1&extensao=ministrou')->assertOk()->streamedContent();
        $this->assertStringNotContainsString('Carla Dias', $csv);
    }
}
