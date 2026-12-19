<?php

namespace App\Models;

use App\Support\Idiomas;
use App\Support\PaginasProntas;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Site extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['sem_pagina' => 'boolean', 'blocos_prontos' => 'array', 'secoes_prontas' => 'array', 'desativado_em' => 'datetime', 'idiomas' => 'array', 'paginas_iniciais' => 'array'];
    }

    /** O site já nasce com as páginas prontas no menu (só aparecem quando há dados, como o Lattes) */
    protected static function booted(): void
    {
        static::created(function (Site $site) {
            foreach (array_keys(PaginasProntas::TODAS) as $tipo) {
                $site->alternarNoMenu($tipo, null, true);
            }
        });
    }

    /** Cadastro do aluno dono do site; null no site de um admin que não é aluno */
    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class, 'codpes', 'codpes');
    }

    /**
     * Sites que aparecem na home: de alunos (com ou sem vínculo), no ar, com endereço
     * e com algo para mostrar: uma página criada, o Lattes ou cursos de extensão.
     */
    public function scopeListados(Builder $query): void
    {
        $query->where('sem_pagina', false)
            ->whereNull('desativado_em')
            ->whereHas('aluno', fn ($q) => $q->whereNull('bloqueado_em'))
            ->whereHas('enderecos')
            ->where(fn ($q) => $q->whereHas('paginas')->orWhereHas('aluno.lattes')->orWhereHas('aluno.extensao'));
    }

    public function enderecos(): HasMany
    {
        return $this->hasMany(Endereco::class);
    }

    /** Endereço do e-mail @usp.br */
    public function padrao(): HasOne
    {
        return $this->hasOne(Endereco::class)->where('padrao', true);
    }

    /** Link alternativo escolhido pela pessoa (um só) */
    public function alternativo(): HasOne
    {
        return $this->hasOne(Endereco::class)->where('padrao', false);
    }

    /** Endereço usado na listagem: o alternativo ou, se não houver, o do e-mail */
    public function endereco(): HasOne
    {
        return $this->hasOne(Endereco::class)->ofMany(['padrao' => 'min', 'id' => 'min']);
    }

    /** Endereço para links públicos: null se o site está fora do ar ou ainda não tem endereço */
    public function enderecoPublico(): ?Endereco
    {
        return $this->publicado() ? $this->endereco : null;
    }

    /** Páginas de um idioma (sem dizer qual, as em português). create() já grava o idioma. */
    public function paginas(string $idioma = Idiomas::PADRAO): HasMany
    {
        return $this->hasMany(Pagina::class)->withAttributes(['idioma' => $idioma])->orderBy('ordem')->orderBy('id');
    }

    /** As páginas de todos os idiomas: para achar uma pelo número ou ver onde um anexo é usado */
    public function todasAsPaginas(): HasMany
    {
        return $this->hasMany(Pagina::class);
    }

    /** Itens e subitens do menu de um idioma, na ordem em que aparecem */
    public function menuItens(string $idioma = Idiomas::PADRAO): HasMany
    {
        return $this->hasMany(MenuItem::class)->withAttributes(['idioma' => $idioma])->orderBy('ordem')->orderBy('id');
    }

    /** Outros idiomas ligados pela pessoa, na ordem de Idiomas::TODOS */
    public function idiomasAtivos(): array
    {
        return array_values(array_intersect(array_keys(Idiomas::TODOS), $this->idiomas ?? []));
    }

    /** O português ou um idioma ligado? */
    public function temIdioma(?string $idioma): bool
    {
        return $idioma === Idiomas::PADRAO || in_array($idioma, $this->idiomasAtivos(), true);
    }

    /** Página que abre em /fulano/en; null = só o nome da pessoa. Em português, ver inicial(). */
    public function paginaInicialEm(string $idioma): ?Pagina
    {
        $id = $this->paginas_iniciais[$idioma] ?? null;

        return $id ? $this->paginas($idioma)->find($id) : null;
    }

    /** Põe no fim do menu ou tira dele uma página própria (pagina_id) ou pronta */
    public function alternarNoMenu(string $tipo, ?int $paginaId, bool $mostrar, string $idioma = Idiomas::PADRAO): void
    {
        $item = $this->menuItens($idioma)->where('tipo', $tipo)->where('pagina_id', $paginaId)->first();
        if ($mostrar && ! $item) {
            $this->menuItens($idioma)->create(['tipo' => $tipo, 'pagina_id' => $paginaId, 'ordem' => $this->menuItens($idioma)->max('ordem') + 1]);
        } elseif (! $mostrar) {
            $item?->delete(); // os subitens dele viram itens
        }
    }

    public function paginaInicial(): BelongsTo
    {
        return $this->belongsTo(Pagina::class, 'pagina_inicial_id');
    }

    /**
     * O que abre no endereço do site: "pagina:12", o tipo de uma página pronta ou null (só os dados da pessoa).
     * Sem escolha, ou se a página pronta escolhida não existir mais, é o Lattes. $prontas: PaginasProntas::disponiveis()
     */
    public function inicial(array $prontas): ?string
    {
        if ($this->pagina_inicial_id) {
            return MenuItem::PAGINA.':'.$this->pagina_inicial_id;
        }

        return isset($prontas[$this->pagina_inicial_pronta]) ? $this->pagina_inicial_pronta : (isset($prontas['lattes']) ? 'lattes' : null);
    }

    /** Blocos que uma página automática mostra, na ordem escolhida pela pessoa (PaginasProntas::secoes) */
    public function secoes(string $tipo): array
    {
        return PaginasProntas::secoes($tipo, $this->secoes_prontas);
    }

    /** Blocos de uma página automática que vêm fechados, só com o título (PaginasProntas::fechadas) */
    public function fechadas(string $tipo): array
    {
        return PaginasProntas::fechadas($tipo, $this->secoes_prontas);
    }

    public function imagens(): HasMany
    {
        return $this->hasMany(Imagem::class);
    }

    public function arquivos(): HasMany
    {
        return $this->hasMany(Arquivo::class);
    }

    /** Foto enviada pela pessoa; sem ela a lista mostra as iniciais */
    public function foto(): BelongsTo
    {
        return $this->belongsTo(Imagem::class, 'foto_id');
    }

    /**
     * No ar enquanto a pessoa quiser ter página. Quem perde o vínculo não entra mais no sistema,
     * mas o site continua funcionando. Sai do ar se o admin o desativou ou bloqueou o aluno.
     */
    public function publicado(): bool
    {
        return ! $this->sem_pagina && ! $this->suspenso();
    }

    /** Fora do ar por decisão do admin: site desativado ou aluno bloqueado. O conteúdo fica guardado. */
    public function suspenso(): bool
    {
        return $this->desativado_em !== null || $this->aluno?->bloqueado_em !== null;
    }

    /**
     * Imagens e arquivos abrem para todos, a não ser que o admin tenha tirado o site do ar:
     * aí só o dono (para corrigir) e os admins os veem.
     */
    public function anexosVisiveisPara(?User $user): bool
    {
        return ! $this->suspenso()
            || ($user && ((int) $user->codpes === (int) $this->codpes || User::ehAdmin($user->codpes)));
    }

    /**
     * Garante o endereço padrão (o que vem antes do @usp.br). Devolve false se ele já é de
     * outra pessoa ou é reservado: nesse caso o site fica com os endereços que já tinha.
     */
    public function definirEnderecoPadrao(?string $email): bool
    {
        $slug = Slug::doEmail($email);
        if ($slug === null) {
            return true; // sem e-mail @usp.br não há endereço padrão
        }

        $existente = Endereco::where('slug', $slug)->first();
        if (($existente && $existente->site_id !== $this->id) || Slug::reservado($slug)) {
            return false;
        }
        if ($existente?->padrao) {
            return true;
        }

        // O e-mail mudou: o endereço antigo só fica, como link alternativo, se a pessoa ainda não tiver um
        $padrao = Endereco::where('site_id', $this->id)->where('padrao', true);
        if ($existente || ! $this->alternativo()->exists()) {
            $padrao->update(['padrao' => false]);
        } else {
            $padrao->delete();
        }
        Endereco::updateOrCreate(['slug' => $slug], ['site_id' => $this->id, 'padrao' => true]);

        return true;
    }
}
