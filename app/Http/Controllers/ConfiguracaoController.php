<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\Pagina;
use App\Models\Site;
use App\Support\Idiomas;
use App\Support\PaginasProntas;
use App\Support\Paleta;
use App\Support\Slug;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ConfiguracaoController extends Controller
{
    public function index(Request $request)
    {
        $site = $request->user()->site();

        return view('configuracoes.index', [
            'site' => $site,
            'alternativo' => $site->alternativo,
            'paginas' => $site->paginas,
            'prontas' => PaginasProntas::disponiveis($site),
            'menuItens' => $site->menuItens()->with('pagina')->get(),
            'imagens' => $site->imagens()->latest()->get(),
            'arquivos' => $site->arquivos()->latest()->get(),
        ]);
    }

    /** A pessoa pode não querer uma página: o site inteiro sai do ar, sem apagar nada */
    public function terPagina(Request $request)
    {
        $request->validate(['ter_pagina' => 'required|boolean'], ['ter_pagina.*' => 'Escolha se você quer ter uma página.']);
        $ter = $request->boolean('ter_pagina');
        $request->user()->site()->update(['sem_pagina' => ! $ter]);

        return $this->voltar($ter ? 'Sua página está ativada.' : 'Sua página está desativada. Seu nome sai da lista de alunos até você ativá-la de novo.');
    }

    /** Link alternativo: um por pessoa, além do endereço do e-mail. Em branco, é removido. */
    public function endereco(Request $request)
    {
        $alternativo = $request->user()->site()->alternativo;
        $request->merge(['slug' => Str::lower(trim((string) $request->slug, " \t/"))]);

        if ($request->slug === '') {
            $alternativo?->delete();

            return $this->voltar('Link alternativo removido.');
        }

        $request->validate([
            'slug' => [
                'string', 'min:2', 'max:60', 'regex:'.Slug::FORMATO,
                Rule::unique('enderecos')->ignore($alternativo?->id),
                function ($atributo, $valor, $falha) {
                    if (Slug::reservado($valor)) {
                        $falha('Este endereço é reservado pelo sistema.');
                    }
                },
            ],
        ], [
            'slug.min' => 'O endereço precisa ter pelo menos 2 caracteres.',
            'slug.max' => 'O endereço pode ter no máximo 60 caracteres.',
            'slug.regex' => 'Use só letras sem acento, números, ponto, hífen e sublinhado.',
            'slug.unique' => 'Este endereço já está em uso.',
        ]);

        $request->user()->site()->alternativo()->updateOrCreate(['padrao' => false], ['slug' => $request->slug]);

        return $this->voltar('Link alternativo salvo.');
    }

    /** Paleta de cores do site; os logos acompanham */
    public function cores(Request $request)
    {
        $dados = $request->validate(
            ['paleta' => ['required', Rule::in(array_keys(Paleta::TODAS))]],
            ['paleta.*' => 'Escolha uma das combinações de cores.'],
        );
        $request->user()->site()->update($dados);

        return $this->voltar('Cores salvas.');
    }

    /**
     * Itens e subitens do menu, ordem das páginas, blocos laterais e qual página abre o site.
     * Cada aba manda só a parte dela: o que não veio no formulário fica como está.
     * Com "idioma", mexe só nas páginas e no menu daquele idioma; páginas automáticas existem só em português.
     */
    public function menu(Request $request)
    {
        $dados = $request->validate([
            'com_menu' => 'boolean',
            'itens' => 'array|max:100',
            'itens.*.alvo' => ['required', 'regex:/^(pagina:\d+|[a-z]+)$/'],
            'itens.*.titulo' => 'nullable|string|max:100|required_if:itens.*.alvo,'.MenuItem::GRUPO,
            'itens.*.subitem' => 'nullable|boolean',
            'ordem' => 'array',
            'ordem.*' => 'integer',
            'pagina_inicial' => ['nullable', 'string', 'regex:/^(pagina:\d+|\d+|[a-z]+)$/'],
            'lateral' => 'array',
            'lateral.*' => ['nullable', Rule::in(array_keys(Pagina::LATERAIS))],
            // aba "Blocos laterais": páginas próprias e automáticas, na ordem em que aparecem
            'blocos' => 'array|max:200',
            'blocos.*.alvo' => ['required', 'regex:/^(pagina:\d+|[a-z]+)$/'],
            'blocos.*.lado' => ['nullable', Rule::in(array_keys(Pagina::LATERAIS))],
            // um idioma desligado não vira português: o menu em português seria trocado pelo do outro idioma
            'idioma' => ['nullable', Rule::in($request->user()->site()->idiomasAtivos())],
        ], [
            'itens.*.titulo.required_if' => 'Dê um nome a cada título do menu.',
            'itens.*.titulo.max' => 'O nome de um item do menu pode ter no máximo 100 caracteres.',
        ]);
        $site = $request->user()->site();
        $idioma = $dados['idioma'] ?? Idiomas::PADRAO;

        DB::transaction(function () use ($dados, $site, $idioma) {
            foreach (array_values($dados['ordem'] ?? []) as $posicao => $id) {
                $site->paginas($idioma)->whereKey($id)->update([
                    'ordem' => $posicao + 1,
                    'lateral' => $dados['lateral'][$id] ?? null,
                ]);
            }
            if (array_key_exists('blocos', $dados)) {
                $this->gravarBlocos($site, $dados['blocos'], $idioma);
            }
            if (request()->has('pagina_inicial') && $idioma !== Idiomas::PADRAO) {
                // nos outros idiomas, só páginas da pessoa; em branco, o site abre com o nome dela
                $id = $site->paginas($idioma)->find(Str::after($dados['pagina_inicial'] ?? '', MenuItem::PAGINA.':') ?: 0)?->id;
                $site->update(['paginas_iniciais' => array_filter([$idioma => $id] + ($site->paginas_iniciais ?? [])) ?: null]);
            } elseif (request()->has('pagina_inicial')) {
                // só o número: formulário aberto antes de as páginas prontas poderem ser a inicial
                $inicial = Str::after($dados['pagina_inicial'] ?? '', MenuItem::PAGINA.':');
                $site->update([
                    // a busca parte do site da pessoa: página de outro site vira null
                    'pagina_inicial_id' => ctype_digit($inicial) ? $site->paginas()->find($inicial)?->id : null,
                    'pagina_inicial_pronta' => isset(PaginasProntas::TODAS[$inicial]) ? $inicial : null,
                ]);
            }

            // sem o campo, o formulário é de antes de o menu ter subitens: não mexe nele
            if ($dados['com_menu'] ?? false) {
                $this->gravarMenu($site, $dados['itens'] ?? [], $idioma);
            }
        });

        return $this->voltar(match (request('aba')) {
            'geral' => 'Página inicial salva.',
            'blocos' => 'Blocos laterais salvos.',
            'menu' => 'Menu salvo.',
            default => 'Páginas e menu atualizados.',
        });
    }

    /** Lado e ordem dos blocos. Páginas próprias ficam em paginas.lateral/ordem; as automáticas, em sites.blocos_prontos. */
    /**
     * O que cada página automática mostra, em que ordem e o que vem fechado (sites.secoes_prontas). Só mexe nas páginas que vieram no formulário;
     * uma página que voltou ao padrão sai da lista, para acompanhar os blocos que o sistema ganhar depois.
     */
    public function secoes(Request $request)
    {
        $dados = $request->validate([
            'secoes' => 'array',
            'secoes.*.ordem' => 'array|max:50',
            'secoes.*.ordem.*' => 'string|max:50',
            'secoes.*.mostrar' => 'array|max:50',
            'secoes.*.mostrar.*' => 'string|max:50',
            'secoes.*.estado' => 'array|max:50',
            'secoes.*.estado.*' => 'in:aberto,fechado',
        ]);
        $site = $request->user()->site();
        $escolhas = $site->secoes_prontas ?? [];
        foreach ($dados['secoes'] ?? [] as $tipo => $escolha) {
            if (isset(PaginasProntas::TODAS[$tipo]) && ($escolha['ordem'] ?? [])) {
                $fechar = array_keys(array_filter($escolha['estado'] ?? [], fn ($e) => $e === 'fechado'));
                $escolhas[$tipo] = PaginasProntas::escolha($tipo, $escolha['ordem'], $escolha['mostrar'] ?? [], array_map('strval', $fechar));
            }
        }
        $site->update(['secoes_prontas' => array_filter($escolhas) ?: null]);

        return $this->voltar('O conteúdo das páginas automáticas foi salvo.');
    }

    private function gravarBlocos(Site $site, array $blocos, string $idioma): void
    {
        $paginas = $site->paginas($idioma)->pluck('id')->all();
        $prontas = [];
        foreach (array_values($blocos) as $posicao => $bloco) {
            [$tipo, $id] = explode(':', $bloco['alvo']) + [1 => null];
            $lado = $bloco['lado'] ?? null;
            if ($tipo === MenuItem::PAGINA && in_array((int) $id, $paginas, true)) {
                $site->paginas($idioma)->whereKey($id)->update(['ordem' => $posicao + 1, 'lateral' => $lado]);
            } elseif (isset(PaginasProntas::TODAS[$tipo]) && $lado) {
                $prontas[] = ['tipo' => $tipo, 'lado' => $lado, 'ordem' => $posicao + 1];
            }
        }
        if ($idioma === Idiomas::PADRAO) {
            $site->update(['blocos_prontos' => $prontas ?: null]);
        }
    }

    /** Refaz o menu na ordem recebida. Um subitem fica dentro do último item que veio antes dele. */
    private function gravarMenu(Site $site, array $itens, string $idioma): void
    {
        $paginas = $site->paginas($idioma)->pluck('id')->all();
        $site->menuItens($idioma)->delete();
        $pai = null;
        $usados = [];
        $ordem = 0;

        foreach ($itens as $item) {
            [$tipo, $paginaId] = explode(':', $item['alvo']) + [1 => null];
            $valido = match ($tipo) {
                MenuItem::PAGINA => in_array((int) $paginaId, $paginas, true),
                MenuItem::GRUPO => true,
                default => $idioma === Idiomas::PADRAO && isset(PaginasProntas::TODAS[$tipo]),
            };
            // cada página aparece uma vez só
            if (! $valido || ($tipo !== MenuItem::GRUPO && in_array($item['alvo'], $usados, true))) {
                continue;
            }
            $usados[] = $item['alvo'];

            $subitem = $pai && ($item['subitem'] ?? false) && $tipo !== MenuItem::GRUPO;
            $novo = $site->menuItens($idioma)->create([
                'tipo' => $tipo,
                'pagina_id' => $paginaId,
                'titulo' => $item['titulo'] ?? null,
                'pai_id' => $subitem ? $pai->id : null,
                'ordem' => ++$ordem,
            ]);
            if (! $subitem) {
                $pai = $novo;
            }
        }
    }
}
