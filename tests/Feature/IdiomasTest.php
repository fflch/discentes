<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\Endereco;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Idiomas em que o aluno quer o site, além do português (sites.idiomas); igual ao sistema dos docentes */
class IdiomasTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Aluno::create(['codpes' => 1234567, 'nome' => 'Fulana de Tal', 'email' => 'fulana@usp.br', 'categoria' => Aluno::POS, 'nivel' => 'DO', 'programa' => 'Letras']);
        $this->site = Site::create(['codpes' => 1234567, 'nome' => 'Fulana de Tal']);
        Endereco::create(['slug' => 'fulana', 'site_id' => $this->site->id, 'padrao' => true]);
        $this->user = User::forceCreate(['name' => 'Fulana de Tal', 'email' => 'fulana@usp.br', 'password' => 'x', 'codpes' => 1234567]);
        $this->user->criarPermissoesPadrao();
    }

    public function test_o_botao_leva_a_escolha_dos_idiomas(): void
    {
        $this->actingAs($this->user)->get('/configuracoes')->assertOk()
            ->assertSee('Seu site está só em português')
            ->assertSee('Configurar minha página em outros idiomas')
            ->assertSee(route('configuracoes.idiomas'), false);
        $this->get('/configuracoes/idiomas')->assertOk()->assertSee('English')->assertSee('Español')->assertSee('Français');
    }

    public function test_botao_no_alto_de_todas_as_telas(): void
    {
        $this->actingAs($this->user)->get('/configuracoes/idiomas')->assertOk()
            ->assertSeeInOrder(['Acessar minha página', 'Configurar em outros idiomas', 'Configurar minha página']);

        $this->site->update(['sem_pagina' => true]);
        $this->get('/configuracoes')->assertOk()->assertDontSee('Configurar em outros idiomas');
    }

    public function test_liga_um_idioma_por_vez_e_segue_para_ele(): void
    {
        $this->actingAs($this->user)->post('/configuracoes/idiomas/fr/ativar')->assertRedirect(route('idiomas.assistente', 'fr'));
        $this->post('/configuracoes/idiomas/en/ativar')->assertRedirect(route('idiomas.assistente', 'en'));
        $this->assertSame(['en', 'fr'], $this->site->fresh()->idiomas); // na ordem da lista

        $this->get('/configuracoes/idiomas')->assertOk()->assertSee('Seus idiomas')->assertSee('Continuar configurando')
            ->assertSee(route('idiomas.desativar', 'en'), false)->assertDontSee(route('idiomas.ativar', 'en'), false)
            ->assertSee(route('idiomas.ativar', 'de'), false);
    }

    public function test_desativar_tira_do_ar_e_guarda_as_paginas(): void
    {
        $this->site->update(['idiomas' => ['en']]);
        $this->site->paginas('en')->create(['titulo' => 'Research', 'slug' => 'research']);

        $this->actingAs($this->user)->post('/configuracoes/idiomas/en/desativar')->assertRedirect(route('configuracoes.idiomas'));
        $this->assertNull($this->site->fresh()->idiomas);
        $this->assertSame(1, $this->site->paginas('en')->count());
        $this->get('/configuracoes/idiomas')->assertSee('1 página guardada');
        $this->get('/fulana/en/research')->assertNotFound();
    }

    public function test_avisa_que_as_paginas_automaticas_sao_so_em_portugues(): void
    {
        $this->actingAs($this->user)->get('/configuracoes/idiomas')->assertOk()
            ->assertSee('As páginas automáticas existem só em português');
    }

    public function test_passo_a_passo_de_um_idioma_desligado_volta_para_a_escolha(): void
    {
        $this->actingAs($this->user)->get('/configuracoes/idiomas/en')->assertRedirect(route('configuracoes.idiomas'));
    }

    public function test_paginas_de_cada_idioma_sao_separadas_e_tem_endereco_proprio(): void
    {
        $this->site->update(['idiomas' => ['en']]);
        $this->site->paginas()->create(['titulo' => 'Pesquisa', 'slug' => 'pesquisa', 'conteudo' => '<p>Texto em português</p>']);

        // o mesmo endereço pode existir nos dois idiomas
        $this->actingAs($this->user)->post('/configuracoes/paginas', [
            'titulo' => 'Research', 'slug' => 'pesquisa', 'conteudo' => '<p>English text</p>', 'no_menu' => 1, 'idioma' => 'en', 'passo' => 'paginas',
        ])->assertRedirect(route('idiomas.assistente', ['en', 'paginas']));
        $research = $this->site->paginas('en')->firstOrFail();
        $this->assertSame('en', $research->idioma);
        $this->assertSame(1, $this->site->paginas()->count());

        $this->get('/fulana/pesquisa')->assertOk()->assertSee('Texto em português')->assertDontSee('English text');
        $this->get('/fulana/en/pesquisa')->assertOk()->assertSee('English text')->assertDontSee('Texto em português');

        // o menu em inglês só tem as páginas em inglês, sem as automáticas
        $this->get('/fulana/en')->assertOk()->assertSee('/fulana/en/pesquisa', false)->assertDontSee('/fulana/lattes', false);

        // bandeiras para trocar de idioma, cada uma para a página inicial do idioma
        $this->get('/fulana/en/pesquisa')->assertSee('class="idiomas-site"', false)
            ->assertSee('href="'.route('site', 'fulana').'"', false)
            ->assertSee('lang = "en"', false);
    }

    public function test_sem_outros_idiomas_nao_ha_bandeiras_nem_versao(): void
    {
        $this->get('/fulana')->assertOk()->assertDontSee('class="idiomas-site"', false);
        $this->get('/fulana/en')->assertNotFound();
        $this->get('/fulana/en/qualquer')->assertNotFound();
    }

    public function test_menu_blocos_e_inicial_de_um_idioma_nao_mexem_no_portugues(): void
    {
        $this->site->update(['idiomas' => ['es']]);
        $pt = $this->site->paginas()->create(['titulo' => 'Contato', 'slug' => 'contato']);
        $this->site->alternarNoMenu('pagina', $pt->id, true);
        $antes = $this->site->menuItens()->count();
        $es = $this->site->paginas('es')->create(['titulo' => 'Contacto', 'slug' => 'contacto', 'conteudo' => '<p>Escríbame</p>']);

        $this->actingAs($this->user)->put('/configuracoes/menu', [
            'idioma' => 'es', 'passo' => 'menu', 'com_menu' => 1,
            // páginas de outro idioma e automáticas são ignoradas
            'itens' => [['alvo' => 'pagina:'.$es->id], ['alvo' => 'pagina:'.$pt->id], ['alvo' => 'lattes']],
        ])->assertRedirect(route('idiomas.assistente', ['es', 'menu']));
        $this->assertSame([$es->id], $this->site->menuItens('es')->pluck('pagina_id')->all());
        $this->assertSame($antes, $this->site->menuItens()->count());

        $this->put('/configuracoes/menu', ['idioma' => 'es', 'blocos' => [['alvo' => 'pagina:'.$es->id, 'lado' => 'direita'], ['alvo' => 'lattes', 'lado' => 'esquerda']]]);
        $this->assertSame('direita', $es->fresh()->lateral);
        $this->assertNull($this->site->fresh()->blocos_prontos);

        $this->put('/configuracoes/menu', ['idioma' => 'es', 'pagina_inicial' => 'pagina:'.$es->id]);
        $this->assertSame(['es' => $es->id], $this->site->fresh()->paginas_iniciais);
        $this->assertNull($this->site->fresh()->pagina_inicial_id);
        $this->get('/fulana/es')->assertOk()->assertSee('Escríbame');
    }

    public function test_idioma_desligado_nao_grava_o_menu(): void
    {
        $this->actingAs($this->user)->put('/configuracoes/menu', ['idioma' => 'fr', 'com_menu' => 1, 'itens' => []])->assertSessionHasErrors('idioma');
        $this->assertGreaterThan(0, $this->site->menuItens()->count()); // o menu em português continua
        $this->post('/configuracoes/paginas', ['titulo' => 'Recherche', 'idioma' => 'fr'])->assertSessionHasErrors('idioma');
    }

    public function test_pagina_em_portugues_nao_pode_usar_codigo_de_idioma(): void
    {
        $this->actingAs($this->user)->post('/configuracoes/paginas', ['titulo' => 'En', 'slug' => 'en'])->assertSessionHasErrors('slug');
    }

    public function test_recusa_idioma_fora_da_lista(): void
    {
        $this->actingAs($this->user)->post('/configuracoes/idiomas/xx/ativar')->assertNotFound();
        $this->assertNull($this->site->fresh()->idiomas);
    }

    public function test_ex_discente_nao_configura_idiomas_mas_a_versao_continua_no_ar(): void
    {
        $this->site->update(['idiomas' => ['en']]);
        $this->site->paginas('en')->create(['titulo' => 'Research', 'slug' => 'research', 'conteudo' => '<p>English text</p>']);
        Aluno::where('codpes', 1234567)->update(['vinculo_perdido_em' => now()]);

        $this->actingAs($this->user)->get('/configuracoes/idiomas')->assertForbidden();
        $this->post('/configuracoes/idiomas/en/desativar')->assertForbidden();
        $this->get('/fulana/en/research')->assertOk()->assertSee('English text');
    }

    public function test_admin_ve_as_paginas_de_todos_os_idiomas(): void
    {
        $this->site->update(['idiomas' => ['en']]);
        $this->site->paginas()->create(['titulo' => 'Pesquisa', 'slug' => 'pesquisa']);
        $this->site->paginas('en')->create(['titulo' => 'Research', 'slug' => 'research']);
        config(['senhaunica.admins' => ['9999999']]);
        $admin = User::forceCreate(['name' => 'Admin', 'email' => 'admin@usp.br', 'password' => 'x', 'codpes' => 9999999]);
        $admin->criarPermissoesPadrao();
        $admin->givePermissionTo(\Spatie\Permission\Models\Permission::where('guard_name', User::$hierarquiaNs)->where('name', 'admin')->first());

        // o admin não tem página: nada de "Acessar minha página", "Configurar em outros idiomas" ou "Configurar minha página"
        $this->actingAs($admin)->get('/admin/sites')->assertOk()->assertSee('Administrador')
            ->assertDontSee('Acessar minha página')->assertDontSee('Configurar em outros idiomas')->assertDontSee('Configurar minha página');
        $this->assertFalse(\App\Models\Site::where('codpes', 9999999)->exists());

        $this->get('/admin/sites')->assertOk()->assertSeeInOrder(['Pesquisa', 'class="bandeira"', '(inglês)', 'Research'], false);
        $this->get('/admin/sites/'.$this->site->id.'/apagar')->assertOk()->assertSee('2 páginas (Pesquisa e Research), em todos os idiomas');

        // /admin/paginas/idiomas: só quem tem página em outro idioma, agrupada por idioma, com link enquanto o idioma está ligado
        $this->get('/admin/sites')->assertSee('href="'.route('admin.idiomas').'"', false);
        $this->get('/admin/paginas/idiomas')->assertOk()
            ->assertSee('1 aluno criou ao menos uma página em outro idioma')
            ->assertSeeInOrder(['Fulana de Tal', 'class="bandeira"', 'inglês', 'href="'.route('site.idioma', ['fulana', 'en', 'research']).'"', 'Research'], false)
            ->assertDontSee('>Pesquisa<', false);
        $this->site->update(['idiomas' => null]);
        $this->get('/admin/paginas/idiomas')->assertOk()->assertSee('(desligado)')
            ->assertDontSee('href="'.route('site.idioma', ['fulana', 'en', 'research']).'"', false);
        $this->site->todasAsPaginas()->where('idioma', 'en')->delete();
        $this->get('/admin/paginas/idiomas')->assertOk()->assertSee('Nenhum aluno criou páginas em outros idiomas ainda.');
    }

    public function test_so_quem_entrou_configura(): void
    {
        $this->get('/configuracoes/idiomas')->assertRedirect();
        $this->post('/configuracoes/idiomas/en/ativar')->assertRedirect();
        $this->assertNull($this->site->fresh()->idiomas);
    }
}
