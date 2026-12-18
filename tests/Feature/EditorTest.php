<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\Endereco;
use App\Models\Site;
use App\Models\User;
use App\Support\Html;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_html_aceita_layout_e_videos_mas_nada_que_saia_da_pagina(): void
    {
        $html = Html::limpar('<div id="sobre" class="row col-md-6 fixed-top" style="display: flex; gap: 1rem; position: fixed; z-index: 9; background: url(x)" onclick="alert(1)">'
            .'<iframe src="https://www.youtube.com/embed/abc" allowfullscreen></iframe><iframe src="https://outro.com/x"></iframe><iframe src="http://www.youtube.com/embed/abc"></iframe>'
            .'<script>alert(1)</script><a href="javascript:alert(1)">x</a><span id="conteudo">y</span><details><summary>Mais</summary>z</details><form><input></form></div>');

        $this->assertSame('<div id="sobre" class="row col-md-6" style="display: flex; gap: 1rem"><iframe src="https://www.youtube.com/embed/abc" allowfullscreen></iframe>'
            .'<iframe></iframe><iframe></iframe><a>x</a><span>y</span><details><summary>Mais</summary>z</details></div>', $html);
    }

    public function test_lista_imagens_e_arquivos_com_as_paginas_em_que_aparecem(): void
    {
        Storage::fake();
        Aluno::create(['codpes' => 1234567, 'nome' => 'Fulana de Tal', 'categoria' => Aluno::POS]);
        $site = Site::create(['codpes' => 1234567, 'nome' => 'Fulana de Tal']);
        Endereco::create(['slug' => 'fulana', 'site_id' => $site->id, 'padrao' => true]);
        $user = User::forceCreate(['name' => 'Fulana de Tal', 'email' => 'fulana@usp.br', 'password' => 'x', 'codpes' => 1234567]);
        $user->criarPermissoesPadrao();
        $this->actingAs($user);

        $imagem = $this->postJson('/configuracoes/imagens', ['imagem' => UploadedFile::fake()->image('Retrato 2026.jpg')])->assertOk()->json();
        $this->assertSame('Retrato 2026.jpg', $imagem['nome']);
        $arquivo = $this->postJson('/configuracoes/arquivos', ['arquivo' => UploadedFile::fake()->create('plano.pdf', 10)])->assertOk()->json();
        $site->paginas()->create(['titulo' => 'Aulas', 'slug' => 'aulas', 'conteudo' => '<a href="'.$arquivo['url'].'">plano</a>']);

        $lista = $this->getJson('/configuracoes/arquivos')->assertOk()->json();
        $this->assertSame(['imagem', 'arquivo'], array_column($lista, 'tipo'));
        $this->assertSame([], $lista[0]['paginas']);
        $this->assertSame('Aulas', $lista[1]['paginas'][0]['titulo']);
        $this->assertSame(url($arquivo['url']), $lista[1]['endereco']);
    }

    public function test_aba_de_arquivos_envia_e_so_apaga_o_que_nao_esta_em_uso(): void
    {
        Storage::fake();
        Aluno::create(['codpes' => 1234567, 'nome' => 'Fulana de Tal', 'categoria' => Aluno::POS]);
        $site = Site::create(['codpes' => 1234567, 'nome' => 'Fulana de Tal']);
        Endereco::create(['slug' => 'fulana', 'site_id' => $site->id, 'padrao' => true]);
        $user = User::forceCreate(['name' => 'Fulana de Tal', 'email' => 'fulana@usp.br', 'password' => 'x', 'codpes' => 1234567]);
        $user->criarPermissoesPadrao();
        $this->actingAs($user);

        $this->post('/configuracoes/arquivos', ['aba' => 'arquivos', 'arquivo' => UploadedFile::fake()->create('edital.pdf', 10)])
            ->assertRedirect(route('configuracoes').'#aba-arquivos');
        $this->post('/configuracoes/arquivos', ['aba' => 'arquivos', 'arquivo' => UploadedFile::fake()->create('avulso.pdf', 10)]);
        [$avulso, $edital] = $site->arquivos()->latest()->orderByDesc('nome')->get()->sortBy('nome')->values()->all();
        $site->paginas()->create(['titulo' => 'Seleção', 'slug' => 'selecao', 'conteudo' => '<a href="'.route('arquivos.show', $edital, false).'">edital</a>']);

        $this->get('/configuracoes')->assertOk()->assertSee('edital.pdf')->assertSee('Seleção')->assertSee('Avulso')
            ->assertSee(preg_replace('#^https?://#', '', url(route('arquivos.show', $avulso, false))));

        $this->delete(route('arquivos.destroy', $edital), ['aba' => 'arquivos'])->assertSessionHas('alert-warning');
        $this->assertNotNull($edital->fresh());
        $this->delete(route('arquivos.destroy', $avulso), ['aba' => 'arquivos'])->assertSessionHas('alert-success');
        $this->assertNull($avulso->fresh());
    }
}
