<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\Endereco;
use App\Models\Imagem;
use App\Models\Lattes;
use App\Models\MenuItem;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    private User $user;

    private Aluno $aluno;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aluno = Aluno::create(['codpes' => 1234567, 'nome' => 'Fulana de Tal', 'categoria' => Aluno::POS, 'nivel' => 'ME', 'programa' => 'Letras']);
        $this->site = Site::create(['codpes' => 1234567, 'nome' => 'Fulana de Tal']);
        Endereco::create(['slug' => 'fulana', 'site_id' => $this->site->id, 'padrao' => true]);
        $this->user = User::forceCreate(['name' => 'Fulana de Tal', 'email' => 'fulana@usp.br', 'password' => 'x', 'codpes' => 1234567]);
        $this->user->criarPermissoesPadrao();
    }

    private function comLattes(): Lattes
    {
        return Lattes::create(['aluno_id' => $this->aluno->id, 'id_lattes' => '1', 'atualizado_em' => '2026-12-01', 'orcid' => '0000-0001',
            'formacao' => [], 'estatisticas' => ['Artigos' => 2], 'premios' => [], 'producao' => [],
            'perfil' => ['areas' => [], 'idiomas' => [], 'linhas' => [], 'projetos' => []]]);
    }

    private function pagina(string $titulo, string $slug)
    {
        return $this->site->paginas()->create(['titulo' => $titulo, 'slug' => $slug]);
    }

    private function salvarMenu(array $itens, array $outros = [])
    {
        return $this->actingAs($this->user)->put('/configuracoes/menu', ['com_menu' => 1, 'itens' => $itens] + $outros);
    }

    public function test_lattes_e_extensao_sao_paginas_automaticas_e_vem_no_menu(): void
    {
        $this->assertSame(['lattes', 'extensao'], $this->site->menuItens()->pluck('tipo')->all());

        // sem Lattes no replicado, a página não existe e não aparece no menu
        $this->get('/fulana/lattes')->assertNotFound();
        $this->get('/fulana')->assertOk()->assertSee('Mestrado · Letras');

        $this->comLattes();
        $this->get('/fulana')->assertOk()->assertSee('Currículo Lattes');
        $this->get('/fulana/lattes')->assertOk()->assertSee('Mestrado · Letras');
        foreach (['/fulana/disciplinas-do-semestre', '/fulana/orientacoes-em-andamento', '/fulana/pos-graduacao'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_pagina_pronta_abre_pelo_endereco_mesmo_fora_do_menu(): void
    {
        $this->comLattes();
        $this->salvarMenu([]);
        $this->get('/fulana/lattes')->assertOk()->assertSee('Currículo Lattes');

        $this->salvarMenu([
            ['alvo' => 'grupo', 'titulo' => 'Pesquisa', 'subitem' => 0],
            ['alvo' => 'lattes', 'titulo' => 'Meu <i>currículo</i>', 'subitem' => 1],
        ])->assertSessionHasNoErrors();

        $this->get('/fulana/lattes')->assertOk()->assertSeeInOrder(['Pesquisa', 'Meu &lt;i&gt;currículo&lt;/i&gt;'], false);
        $this->get('/configuracoes')->assertOk()->assertSee('value="Pesquisa"', false);
        $this->get('/configuracoes/passo-a-passo/menu')->assertOk();
        $this->get('/configuracoes/passo-a-passo/prontas')->assertOk()->assertSee('Currículo Lattes');
    }

    public function test_aluno_pode_nao_querer_uma_pagina(): void
    {
        $link = 'href="'.route('site', 'fulana').'"';
        $this->pagina('Contato', 'contato');
        $this->get('/')->assertSee($link, false);

        $this->actingAs($this->user)->put('/configuracoes/ter-pagina', ['ter_pagina' => 0])->assertSessionHasNoErrors();
        foreach (['/fulana', '/fulana/contato'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->get('/')->assertOk()->assertDontSee($link, false);
        $this->get('/configuracoes')->assertOk()->assertSee('Não quero ter uma página')->assertDontSee('Minhas páginas');
        $this->get('/configuracoes/passo-a-passo')->assertOk()->assertSee('Passo 1 de 3');
        $this->get('/configuracoes/passo-a-passo/pronto')->assertOk()->assertSee('Sua página está desativada');

        $this->put('/configuracoes/ter-pagina', ['ter_pagina' => 1, 'passo' => 'foto'])->assertRedirect(route('assistente', 'foto'));
        $this->get('/fulana/contato')->assertOk();
        $this->get('/')->assertSee($link, false);
        $this->get('/configuracoes')->assertOk()->assertSee('Minhas páginas')->assertSee('Blocos laterais');
    }

    public function test_mostra_o_endereco_para_divulgar(): void
    {
        $this->pagina('Contato', 'contato');
        $url = fn (string $slug) => '<span class="url">'.Str::after(route('site', $slug), '://').'</span>';
        $copiar = fn (string $slug) => 'data-link="'.route('site', $slug).'"';
        $this->get('/')->assertSee($url('fulana'), false);
        $this->get('/fulana')->assertSee($copiar('fulana'), false);

        // com link alternativo, é ele que aparece, mesmo para quem chegou pelo do e-mail
        $this->actingAs($this->user)->put('/configuracoes/endereco', ['slug' => 'vvvv'])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/')->assertSee($url('vvvv'), false)->assertDontSee($url('fulana'), false);
        foreach (['/vvvv', '/fulana', '/fulana/contato'] as $pagina) {
            $this->get($pagina)->assertOk()->assertSee($copiar('vvvv'), false);
        }

        $this->site->update(['sem_pagina' => true]);
        $this->get('/')->assertDontSee('class="url"', false);
    }

    public function test_pagina_com_subitens_e_a_primeira_da_lista(): void
    {
        $this->comLattes();
        $pesquisa = $this->pagina('Pesquisa', 'pesquisa');
        $this->salvarMenu([
            ['alvo' => 'pagina:'.$pesquisa->id, 'subitem' => 1], // o primeiro nunca é subitem
            ['alvo' => 'lattes', 'subitem' => 1],
            ['alvo' => 'lattes', 'subitem' => 0], // repetido: ignorado
        ]);

        [$pai, $filho] = $this->site->menuItens()->get()->all();
        $this->assertNull($pai->pai_id);
        $this->assertSame($pai->id, $filho->pai_id);
        $this->assertSame(2, $this->site->menuItens()->count());
        $this->get('/fulana/pesquisa')->assertOk()->assertSee('href="'.route('site', ['fulana', 'pesquisa']).'"', false);

        // apagar a página deixa o subitem no menu, como item
        $pesquisa->delete();
        $this->assertNull($this->site->menuItens()->sole()->pai_id);
    }

    public function test_nao_aceita_pagina_de_outro_site_nem_grupo_sem_nome(): void
    {
        $outro = Site::create(['codpes' => 7654321, 'nome' => 'Outro']);
        $alheia = $outro->paginas()->create(['titulo' => 'Alheia', 'slug' => 'alheia']);
        $this->salvarMenu([['alvo' => 'pagina:'.$alheia->id], ['alvo' => 'inexistente'], ['alvo' => 'disciplinas']])->assertSessionHasNoErrors();
        $this->assertSame(0, $this->site->menuItens()->count());

        $this->salvarMenu([['alvo' => 'grupo', 'titulo' => '']])->assertSessionHasErrors('itens.0.titulo');
    }

    public function test_formulario_sem_o_menu_nao_apaga_o_menu(): void
    {
        $this->salvarMenu([['alvo' => 'lattes']]);
        $this->actingAs($this->user)->put('/configuracoes/menu', ['ordem' => [0]])->assertSessionHasNoErrors();
        $this->assertSame(1, $this->site->menuItens()->count());
    }

    public function test_qualquer_pagina_pode_ser_a_inicial(): void
    {
        $this->comLattes();
        $sobre = $this->pagina('Sobre mim', 'sobre');
        $this->get('/fulana')->assertOk()->assertSee('Currículo Lattes'); // padrão: o Lattes

        // própria: no formato novo e no do formulário antigo
        foreach (['pagina:'.$sobre->id, $sobre->id] as $valor) {
            $this->salvarMenu([['alvo' => 'lattes']], ['pagina_inicial' => (string) $valor])->assertSessionHasNoErrors();
            $this->assertSame('pagina:'.$sobre->id, $this->site->fresh()->inicial([]));
            $this->get('/fulana')->assertOk()->assertSee('<h1 class="h3">Sobre mim</h1>', false);
        }
        $this->get('/fulana/lattes')->assertOk()->assertSee('Currículo Lattes');

        // de volta ao Lattes: o item do menu leva ao endereço do site
        $this->salvarMenu([['alvo' => 'lattes']], ['pagina_inicial' => 'lattes']);
        $this->get('/fulana')->assertSee('href="'.route('site', 'fulana').'"', false)->assertDontSee(route('site', ['fulana', 'lattes']));
        $this->get('/configuracoes')->assertOk()->assertSee('<option value="lattes" selected', false);

        // apagada a página inicial, volta ao padrão
        $this->salvarMenu([], ['pagina_inicial' => 'pagina:'.$sobre->id]);
        $sobre->delete();
        $this->assertSame('lattes', $this->site->fresh()->inicial(['lattes' => []]));
        $this->get('/fulana')->assertOk()->assertSee('Currículo Lattes');
    }

    public function test_mostrar_no_menu_no_formulario_da_pagina(): void
    {
        $this->actingAs($this->user)->post('/configuracoes/paginas', ['titulo' => 'Contato', 'no_menu' => 1])->assertSessionHasNoErrors();
        $pagina = $this->site->paginas()->sole();
        $this->assertTrue($pagina->menuItem()->exists());

        $this->put('/configuracoes/paginas/'.$pagina->id, ['titulo' => 'Contato'])->assertSessionHasNoErrors();
        $this->assertFalse($pagina->menuItem()->exists());
        $this->get('/fulana/contato')->assertOk();

        $this->post('/configuracoes/paginas', ['titulo' => 'X', 'slug' => 'lattes'])->assertSessionHasErrors('slug');
    }

    public function test_passo_das_paginas_prontas(): void
    {
        $this->comLattes();
        $this->salvarMenu([['alvo' => 'grupo', 'titulo' => 'Pesquisa']]);
        $this->put('/configuracoes/paginas-prontas', ['prontas' => ['lattes', 'disciplinas']])->assertRedirect();

        // só o Lattes existe
        $this->assertSame([['grupo', 'Pesquisa'], ['lattes', null]],
            $this->site->menuItens()->get()->map(fn ($i) => [$i->tipo, $i->titulo])->all());

        $this->put('/configuracoes/paginas-prontas', ['prontas' => []])->assertRedirect();
        $this->assertSame(['grupo'], $this->site->menuItens()->pluck('tipo')->all());
    }

    public function test_foto_aparece_na_pagina_inicial(): void
    {
        $foto = Imagem::create(['site_id' => $this->site->id, 'caminho' => 'imagens/foto.jpg']);
        $url = route('imagens.show', $foto, false);
        $this->get('/fulana')->assertOk()->assertDontSee('<img class="retrato-inicial"', false);
        $this->site->update(['foto_id' => $foto->id]);

        // padrão sem Lattes: os dados da pessoa
        $this->get('/fulana')->assertOk()->assertSee('class="retrato-inicial" src="'.$url.'"', false);

        // própria: se a pessoa já pôs a foto no texto, não repete
        $inicio = $this->pagina('Início', 'inicio');
        $this->salvarMenu([], ['pagina_inicial' => 'pagina:'.$inicio->id]);
        $this->get('/fulana')->assertSee('<img class="retrato-inicial"', false);
        $inicio->update(['conteudo' => '<p><img src="'.$url.'"></p>']);
        $this->get('/fulana')->assertDontSee('<img class="retrato-inicial"', false);

        // o Lattes tem a foto no próprio cabeçalho
        $this->comLattes();
        $this->get('/fulana/lattes')->assertSee('class="retrato"', false)->assertDontSee('<img class="retrato-inicial"', false);
    }

    public function test_formulario_mostra_que_a_pagina_fica_dentro_do_site(): void
    {
        $this->actingAs($this->user)->get('/configuracoes/paginas/create')->assertOk()
            ->assertSee('<span class="prefixo" title="Endereço do seu site">'.preg_replace('#^https?://#', '', route('site', 'fulana')).'/</span>', false);
    }

    public function test_cada_aba_salva_so_a_parte_dela(): void
    {
        $this->comLattes();
        $contato = $this->pagina('Contato', 'contato');
        $projeto = $this->pagina('Projeto', 'projeto');
        $this->salvarMenu([['alvo' => 'pagina:'.$contato->id], ['alvo' => 'lattes']], ['pagina_inicial' => 'lattes']);

        // blocos: não mexe na página inicial nem no menu
        $this->put('/configuracoes/menu', ['aba' => 'blocos', 'ordem' => [$projeto->id, $contato->id], 'lateral' => [$projeto->id => 'direita']])
            ->assertRedirect(route('configuracoes').'#aba-blocos');
        $this->assertSame('lattes', $this->site->fresh()->pagina_inicial_pronta);
        $this->assertSame(['pagina', 'lattes'], $this->site->menuItens()->pluck('tipo')->all());
        $this->assertSame(['direita', 1], [$projeto->fresh()->lateral, $projeto->fresh()->ordem]);
        $this->assertNull($contato->fresh()->lateral);

        // página inicial: não mexe no menu nem nos blocos
        $this->put('/configuracoes/menu', ['aba' => 'geral', 'pagina_inicial' => 'pagina:'.$projeto->id])->assertRedirect(route('configuracoes').'#aba-geral');
        $this->assertSame($projeto->id, $this->site->fresh()->pagina_inicial_id);
        $this->assertSame(['pagina', 'lattes'], $this->site->menuItens()->pluck('tipo')->all());
        $this->assertSame('direita', $projeto->fresh()->lateral);

        // menu: não mexe na página inicial
        $this->put('/configuracoes/menu', ['aba' => 'menu', 'com_menu' => 1, 'itens' => [['alvo' => 'pagina:'.$contato->id]]])->assertRedirect(route('configuracoes').'#aba-menu');
        $this->assertSame($projeto->id, $this->site->fresh()->pagina_inicial_id);
        $this->assertSame(['pagina'], $this->site->menuItens()->pluck('tipo')->all());

        $this->get('/configuracoes')->assertOk()
            ->assertSeeInOrder(['Geral', 'Minhas páginas', 'Arquivos', 'Páginas automáticas', 'Menu', 'Blocos laterais'])
            ->assertSee(preg_replace('#^https?://#', '', route('site', ['fulana', 'projeto'])))
            ->assertSee('Fora do menu: abre só pelo endereço');
    }

    public function test_bloco_lateral_com_o_lattes(): void
    {
        $this->comLattes();
        $contato = $this->pagina('Contato', 'contato');
        $this->site->update(['pagina_inicial_id' => $contato->id]);
        $this->salvarMenu([]);

        $this->put('/configuracoes/menu', ['aba' => 'blocos', 'blocos' => [
            'lattes' => ['alvo' => 'lattes', 'lado' => 'direita'],
            'pagina-'.$contato->id => ['alvo' => 'pagina:'.$contato->id, 'lado' => 'direita'],
        ]])->assertRedirect(route('configuracoes').'#aba-blocos');

        $this->assertSame([['tipo' => 'lattes', 'lado' => 'direita', 'ordem' => 1]], $this->site->fresh()->blocos_prontos);
        $this->assertSame(['direita', 2], [$contato->fresh()->lateral, $contato->fresh()->ordem]);

        $outra = $this->pagina('Outra', 'outra');
        $this->get('/fulana/outra')->assertOk()
            ->assertSeeInOrder(['bloco-pronto', 'Lattes', 'ORCID 0000-0001', 'Ver o currículo', 'Contato'], false)
            ->assertSee('href="'.route('site', ['fulana', 'lattes']).'"', false);
        $this->get('/fulana/lattes')->assertOk()->assertDontSee('class="bloco bloco-pronto"', false);
        $this->assertNotNull($outra);
    }

    public function test_passo_a_passo_segue_as_abas(): void
    {
        $this->comLattes();
        $contato = $this->pagina('Contato', 'contato');
        $this->actingAs($this->user);
        $passos = ['ter-pagina', 'foto', 'cores', 'link', 'paginas', 'prontas', 'conteudo', 'menu', 'blocos', 'inicial', 'pronto'];
        foreach ($passos as $n => $passo) {
            $this->get('/configuracoes/passo-a-passo/'.$passo)->assertOk()->assertSee('Passo '.($n + 1).' de '.count($passos));
        }
        $this->get('/configuracoes/passo-a-passo/blocos')->assertSee('Salvar e continuar')->assertSee('(automática)');

        $this->put('/configuracoes/menu', ['passo' => 'inicial', 'blocos' => ['pagina-'.$contato->id => ['alvo' => 'pagina:'.$contato->id, 'lado' => 'esquerda']]])
            ->assertRedirect(route('assistente', 'inicial'));
        $this->assertSame('esquerda', $contato->fresh()->lateral);
        $this->put('/configuracoes/menu', ['passo' => 'pronto', 'pagina_inicial' => 'pagina:'.$contato->id])->assertRedirect(route('assistente', 'pronto'));
        $this->assertSame($contato->id, $this->site->fresh()->pagina_inicial_id);
        $this->get('/configuracoes/passo-a-passo/pronto')->assertSee('#aba-arquivos', false);
    }

    public function test_sem_lattes_o_passo_das_automaticas_some(): void
    {
        $this->actingAs($this->user)->get('/configuracoes/passo-a-passo/prontas')->assertRedirect(route('assistente'));
        $this->assertSame(0, MenuItem::where('tipo', 'disciplinas')->count());
    }
}
