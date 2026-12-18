<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\Endereco;
use App\Models\Lattes;
use App\Models\Site;
use App\Services\ReplicadoLattes;
use App\Support\LattesXml;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class LattesTest extends TestCase
{
    use RefreshDatabase;

    private function aluno(): Aluno
    {
        $aluno = Aluno::forceCreate(['codpes' => 1234567, 'nome' => 'Fulana de Tal', 'categoria' => Aluno::POS, 'nivel' => 'DO', 'programa' => 'Antropologia Social']);
        $site = Site::forceCreate(['codpes' => 1234567, 'nome' => 'Fulana de Tal']);
        Endereco::forceCreate(['slug' => 'fulana', 'site_id' => $site->id, 'padrao' => true]);

        return $aluno;
    }

    /** Linha gravada antes de LattesXml::VERSAO existir: é o que há no banco logo depois do deploy */
    private function copiaAntiga(Aluno $aluno): Lattes
    {
        return Lattes::create([
            'aluno_id' => $aluno->id, 'id_lattes' => '1', 'atualizado_em' => '2026-12-04', 'formacao' => [['titulo' => 'Mestrado', 'curso' => 'Letras', 'instituicao' => 'USP', 'ano' => '2000']],
            'estatisticas' => ['Artigos' => 7], 'premios' => [],
            'perfil' => ['areas' => [], 'idiomas' => [], 'linhas' => [], 'projetos' => [['titulo' => 'P', 'inicio' => '2020', 'fim' => '', 'descricao' => '', 'financiadores' => []]]],
            'producao' => ['Publicações' => ['Trabalhos em eventos' => [['ano' => '2001', 'titulo' => 'T', 'autores' => null, 'detalhe' => '', 'link' => null]]]],
        ]);
    }

    public function test_pagina_abre_com_a_copia_antiga(): void
    {
        $this->copiaAntiga($this->aluno());

        $this->get('/fulana')->assertOk()->assertSee('Artigos')->assertSee('Trabalhos em eventos')->assertSee('Em andamento')
            ->assertSee('Doutorado · Antropologia Social')->assertDontSee('class="retrato"', false);
    }

    public function test_mostra_a_foto_enviada(): void
    {
        $this->copiaAntiga($this->aluno());
        $site = Site::first();
        $foto = $site->imagens()->create(['caminho' => 'imagens/1/foto.jpg']);
        $site->update(['foto_id' => $foto->id]);

        $this->get('/fulana')->assertOk()->assertSee('src="'.route('imagens.show', $foto, false).'" alt="Foto de Fulana de Tal"', false);
    }

    public function test_sync_refaz_copia_de_versao_anterior_uma_vez_so(): void
    {
        $this->copiaAntiga($this->aluno());
        $this->mock(ReplicadoLattes::class, function (MockInterface $m) {
            $m->shouldReceive('datas')->andReturn([1234567 => ['id' => '1', 'data' => '2026-12-04']]);
            $m->shouldReceive('xml')->once()->andReturn(simplexml_load_string('<CURRICULO-VITAE><DADOS-GERAIS/></CURRICULO-VITAE>'));
        });

        $this->artisan('lattes:sync')->assertSuccessful();
        $this->artisan('lattes:sync')->assertSuccessful();
        $this->assertSame(LattesXml::VERSAO, Lattes::first()->perfil['versao']);
    }

    public function test_sync_so_busca_quem_tem_site(): void
    {
        Aluno::forceCreate(['codpes' => 7654321, 'nome' => 'Sem Site', 'categoria' => Aluno::IC]);
        $this->mock(ReplicadoLattes::class, fn (MockInterface $m) => $m->shouldNotReceive('datas'));
        $this->artisan('lattes:sync')->assertSuccessful();

        $this->aluno();
        $this->mock(ReplicadoLattes::class, function (MockInterface $m) {
            $m->shouldReceive('datas')->once()->with([1234567])->andReturn([]);
        });
        $this->artisan('lattes:sync')->assertSuccessful();
    }
}
