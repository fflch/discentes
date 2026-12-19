@extends('site.layout')

@section('title', 'Lattes - '.$site->nome)

@section('styles')
@parent
<style>
  /* usa as cores da skin fflch; em outra skin valem as cores depois da vírgula */
  .lattes { --cor: var(--fflch-blue, #062b6f); --fundo: var(--fflch-blue-50, #eef2fa); --destaque: var(--fflch-accent, #fcb421); --suave: var(--fflch-muted, #5d6a85); --linha: var(--fflch-line, #e3e8f1); margin-bottom: 3rem; }
  .lattes header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem 1.5rem; margin-bottom: 1.5rem; }
  .lattes .retrato { flex: 0 0 auto; width: 7.5rem; height: 7.5rem; border-radius: 50%; object-fit: cover; background: var(--fundo); }
  .lattes .identificacao { flex: 1 1 16rem; }
  .lattes h1 { font-size: 2.25rem; font-weight: 700; letter-spacing: -.02em; margin: 0; color: var(--cor); }
  .lattes h2 { font-size: 1.35rem; font-weight: 700; letter-spacing: -.01em; color: var(--cor); margin: 0 0 1rem; }
  .lattes section { margin-bottom: 2.25rem; }
  .lattes .departamento { font-size: 1.15rem; font-weight: 500; margin: .25rem 0; }
  .lattes .suave { color: var(--suave); }

  .lattes .numeros { display: grid; grid-template-columns: repeat(auto-fit, minmax(9.5rem, 1fr)); gap: 1.25rem 1.5rem; margin: 0 0 1.25rem; padding: 1.75rem 2rem; background: var(--fundo); border-radius: 1rem; }
  .lattes .numeros div { display: flex; flex-direction: column-reverse; justify-content: flex-end; }
  .lattes .numeros dd { font-size: 2.5rem; font-weight: 700; letter-spacing: -.02em; line-height: 1.1; color: var(--cor); margin: 0; }
  .lattes .numeros dd a { color: inherit; }
  .lattes .numeros dd a:hover, .lattes .numeros dd a:focus { text-decoration: underline; text-decoration-color: var(--destaque); text-decoration-thickness: 3px; text-underline-offset: .2em; }
  .lattes .numeros dt { font-weight: 400; font-size: .9rem; line-height: 1.3; color: var(--suave); }

  .lattes .completo { padding: .6rem 1.25rem; border-radius: 2rem; background: var(--cor); color: #fff; font-weight: 500; }
  .lattes .completo:hover, .lattes .completo:focus { background: var(--destaque); color: var(--cor); text-decoration: none; }

  .lattes .resumo { font-size: 1.05rem; line-height: 1.7; max-width: 70ch; }

  .lattes .formacao { list-style: none; margin: 0; padding: 0; }
  .lattes .formacao li { position: relative; padding: 0 0 1.4rem 1.6rem; }
  .lattes .formacao li::before { content: ""; position: absolute; left: 0; top: .35rem; width: .8rem; height: .8rem; border-radius: 50%; background: var(--destaque); }
  .lattes .formacao li:not(:last-child)::after { content: ""; position: absolute; left: calc(.4rem - 1px); top: 1.4rem; bottom: -.1rem; width: 2px; background: var(--linha); }
  .lattes .formacao strong { display: block; }

  .lattes .premios { list-style: none; margin: 0; padding: 0; max-width: 70ch; }
  .lattes .premios li { display: flex; gap: 1rem; padding: .6rem 0; border-bottom: 1px solid var(--linha); }
  .lattes .links { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem 1rem; }
  .lattes .orcid { color: var(--cor); text-decoration: underline; }
  .lattes .etiquetas { display: flex; flex-wrap: wrap; gap: .5rem; list-style: none; margin: 0 0 1rem; padding: 0; }
  .lattes .etiquetas li { padding: .4rem .9rem; border-radius: 1.2rem; background: var(--fundo); color: var(--cor); font-size: .95rem; }

  .lattes .indice { display: flex; flex-wrap: wrap; gap: .5rem; margin: 0 0 2rem; }
  .lattes .indice a { padding: .5rem 1rem; border-radius: 2rem; border: 1px solid var(--linha); color: var(--cor); font-weight: 500; }
  .lattes .indice a:hover, .lattes .indice a:focus { background: var(--cor); color: #fff; text-decoration: none; }
  .lattes section[id], .lattes details[id] { scroll-margin-top: 1rem; }
  .lattes details { border-bottom: 1px solid var(--linha); }
  .lattes summary { padding: .85rem 0; font-size: 1.05rem; font-weight: 600; color: var(--cor); cursor: pointer; }
  .lattes summary span { margin-left: .35rem; font-weight: 400; color: var(--suave); }
  /* listas que abrem e fecham: uma seta no lugar do triângulo, que gira ao abrir */
  .lattes details.lista > summary { display: flex; align-items: baseline; list-style: none; border-radius: .25rem; transition: color .15s; }
  .lattes details.lista > summary::-webkit-details-marker { display: none; }
  .lattes details.lista > summary::before { content: ""; flex: 0 0 auto; width: .5rem; height: .5rem; margin: 0 .85rem 0 .15rem; border-right: 2px solid var(--destaque); border-bottom: 2px solid var(--destaque); transform: translateY(-.1rem) rotate(-45deg); transition: transform .2s ease; }
  .lattes details.lista[open] > summary::before { transform: translateY(-.2rem) rotate(45deg); }
  .lattes details.lista > summary:hover { color: var(--fflch-ink, #24272b); }
  .lattes details.lista > summary:focus-visible { outline: 3px solid var(--destaque); outline-offset: 2px; }
  .lattes details.lista[open] > .itens { animation: lista-abrir .25s ease-out; }
  @keyframes lista-abrir { from { opacity: 0; transform: translateY(-.3rem); } to { opacity: 1; transform: none; } }
  @media (prefers-reduced-motion: reduce) { .lattes details.lista > summary::before, .lattes details.lista[open] > .itens { transition: none; animation: none; } }
  .lattes .itens { list-style: none; margin: 0 0 1.25rem; padding: 0; max-width: 85ch; }
  .lattes .itens li { display: flex; gap: 1rem; padding: .55rem 0; overflow-wrap: anywhere; }
  .lattes .itens li > div { min-width: 0; }
  .lattes .itens .ano { flex: 0 0 3rem; font-weight: 600; color: var(--cor); font-variant-numeric: tabular-nums; }
  .lattes .itens .titulo { display: block; font-weight: 500; }
  .lattes .itens a.titulo { text-decoration: underline; }
  .lattes .itens .suave { display: block; font-size: .925rem; }
  .lattes .descricao { margin: .35rem 0 0; font-size: .95rem; white-space: pre-line; }

  .lattes .premios .ano { flex: 0 0 3rem; font-weight: 600; color: var(--cor); font-variant-numeric: tabular-nums; }
</style>
@endsection

@section('miolo')
@php
  $perfil = $lattes->perfil ?? [];
  // grupos da produção pela chave do bloco; um grupo que saiu de LattesProducao::TIPOS, numa cópia antiga, vai para o fim
  $producao = [];
  foreach ($lattes->producao ?? [] as $grupo => $tipos) {
      $producao[App\Support\PaginasProntas::grupo($grupo)] = [$grupo, $tipos];
  }
  $secoes = $secoes ?? App\Support\PaginasProntas::secoes('lattes', null);
  $secoes = array_merge($secoes, array_diff(array_keys($producao), array_keys(App\Support\PaginasProntas::secoesDe('lattes'))));
  // os fechados vêm só com o título; nos grupos da produção e na pesquisa, os títulos das listas ficam, todas fechadas
  $fechadas ??= [];
  $fechado = fn ($s) => in_array($s, $fechadas, true);

  // na ordem de ESTATISTICAS; cada número leva à lista de onde foi contado, e sai junto com ela
  $numeros = array_filter(array_map(fn ($n) => $lattes->estatisticas[$n] ?? 0, array_combine($n = array_keys(App\Support\LattesXml::ESTATISTICAS), $n)),
      fn ($total, $nome) => $total && in_array(App\Support\PaginasProntas::grupo(App\Support\LattesXml::ESTATISTICAS[$nome][0]), $secoes, true), ARRAY_FILTER_USE_BOTH);
  $pagina = ltrim(request()->getPathInfo(), '/'); // o tema usa <base>, que mudaria o destino de "#..."
  $series = App\Support\LattesSeries::montar($lattes->producao, now()->year);
  $nuvens = $perfil['nuvens'] ?? []; // vazio nas cópias anteriores à versão 3 da extração
  $conteudo = [
      'resumo' => (bool) $lattes->resumo,
      'premios' => (bool) $lattes->premios,
      'formacao' => (bool) $lattes->formacao,
      'areas' => (bool) ($perfil['areas'] ?? []),
      'graficos' => (bool) $series,
      'nuvens' => ($nuvens['palavras'] ?? []) || ($nuvens['coautores'] ?? []),
      'linhas' => (bool) ($perfil['linhas'] ?? []),
      'projetos' => (bool) ($perfil['projetos'] ?? []),
  ] + array_map(fn () => true, $producao);
  $comDados = array_values(array_filter($secoes, fn ($s) => $conteudo[$s] ?? false));

  // o índice segue a ordem dos blocos; linhas e projetos ficam sob "Pesquisa"
  $indice = array_values(array_unique(array_filter(array_map(fn ($s) => match ($s) {
      'graficos' => 'Ao longo dos anos',
      'nuvens' => 'Temas e coautorias',
      'linhas', 'projetos' => 'Pesquisa',
      default => $producao[$s][0] ?? null,
  }, $comDados))));
  $conteudo += ['numeros' => (bool) $numeros, 'indice' => (bool) $indice];

  // blocos vizinhos que dividem o espaço: resumo, prêmios e formação em duas colunas; linhas e projetos sob "Pesquisa"
  $partes = [];
  foreach (array_filter($secoes, fn ($s) => $conteudo[$s] ?? false) as $s) {
      $junto = match ($s) { 'resumo', 'premios', 'formacao' => 'colunas', 'linhas', 'projetos' => 'pesquisa', default => null };
      $ultima = array_key_last($partes);
      if ($junto && $ultima !== null && $partes[$ultima][0] === $junto) {
          $partes[$ultima][1][] = $s;
      } else {
          $partes[] = [$junto ?? $s, [$s]];
      }
  }
  $pesquisa = array_values(array_intersect($comDados, ['linhas', 'projetos']));
  $idPesquisa = true;
@endphp
<article class="lattes">
  <header>
    @if ($site->foto)
      <img class="retrato" src="{{ route('imagens.show', $site->foto, false) }}" alt="Foto de {{ $site->nome }}" width="120" height="120">
    @endif
    <div class="identificacao">
      <h1>Currículo Lattes</h1>
      @include('site.vinculo', ['aluno' => $site->aluno, 'classe' => 'departamento'])
      @if ($lattes->atualizado_em)
        <span class="suave">Atualizado em {{ $lattes->atualizado_em->format('d/m/Y') }}</span>
      @endif
    </div>
    <div class="links">
    @if ($lattes->orcid)
      <a class="orcid" href="https://orcid.org/{{ $lattes->orcid }}" target="_blank" rel="noopener">ORCID {{ $lattes->orcid }}</a>
    @endif
    @if ($lattes->id_lattes)
      <a class="completo" href="https://lattes.cnpq.br/{{ $lattes->id_lattes }}" target="_blank" rel="noopener">
        Ver currículo completo <i class="fas fa-external-link-alt"></i>
      </a>
    @endif
    </div>
  </header>

  @foreach ($partes as [$parte, $chaves])
    @switch ($parte)
      @case ('numeros')
        <dl class="numeros">
          @foreach ($numeros as $nome => $total)
            <div>
              <dt>{{ $nome }}</dt>
              <dd><a href="{{ $pagina }}#{{ Str::slug(implode(' ', array_filter(App\Support\LattesXml::ESTATISTICAS[$nome]))) }}" aria-label="{{ $nome }}: {{ $total }}. Ver a lista">{{ $total }}</a></dd>
            </div>
          @endforeach
        </dl>
        @break

      @case ('indice')
        <nav class="indice" aria-label="Seções do currículo">
          @foreach ($indice as $nome)
            <a href="{{ $pagina }}#{{ Str::slug($nome) }}">{{ $nome }}</a>
          @endforeach
        </nav>
        @break

      @case ('colunas')
        {{-- a formação numa coluna estreita, ao lado do resumo e dos prêmios; fica à esquerda se vier antes deles --}}
        @php
          $largas = array_values(array_diff($chaves, ['formacao']));
          $colunas = array_filter([$chaves[0] === 'formacao' ? 'formacao' : null, $largas ? 'largas' : null, in_array('formacao', $chaves, true) && $chaves[0] !== 'formacao' ? 'formacao' : null]);
        @endphp
        <div class="row">
          @foreach ($colunas as $coluna)
            @if ($coluna === 'largas')
              <div class="col-lg-7">
                @foreach ($largas as $chave)
                  @if ($chave === 'resumo')
                    <x-bloco titulo="Resumo" :fechado="$fechado('resumo')">
                      <p class="resumo">{!! nl2br(e($lattes->resumo)) !!}</p>
                    </x-bloco>
                  @else
                    <x-bloco titulo="Prêmios e títulos" :fechado="$fechado('premios')" :total="count($lattes->premios)">
                      <ul class="premios">
                        {{-- do mais recente para o mais antigo --}}
                        @foreach (array_reverse($lattes->premios) as $p)
                          <li><span class="ano">{{ $p['ano'] }}</span> <span>{{ $p['nome'] }}</span></li>
                        @endforeach
                      </ul>
                    </x-bloco>
                  @endif
                @endforeach
              </div>
            @else
              <div class="col-lg-5">
              <x-bloco titulo="Formação acadêmica" :fechado="$fechado('formacao')" :total="count($lattes->formacao)">
                <ol class="formacao">
                  @foreach ($lattes->formacao as $f)
                    <li>
                      <strong>{{ $f['titulo'] }}{{ $f['curso'] ? ' em '.$f['curso'] : '' }}</strong>
                      <span class="suave">{{ implode(', ', array_filter([$f['instituicao'], $f['ano'], $f['situacao'] ?? null])) }}</span>
                    </li>
                  @endforeach
                </ol>
              </x-bloco>
              </div>
            @endif
          @endforeach
        </div>
        @break

      @case ('areas')
        <x-bloco titulo="Áreas de atuação" :fechado="$fechado('areas')" :total="count($perfil['areas'])">
          <ul class="etiquetas">
            @foreach ($perfil['areas'] as $area)
              <li>{{ $area }}</li>
            @endforeach
          </ul>
          @if ($perfil['idiomas'] ?? [])
            <p class="suave">Idiomas: {{ implode(', ', $perfil['idiomas']) }}</p>
          @endif
        </x-bloco>
        @break

      @case ('graficos')
        @include('site.lattes-graficos', ['fechado' => $fechado('graficos')])
        @break

      @case ('nuvens')
        @include('site.lattes-nuvens', ['fechado' => $fechado('nuvens')])
        @break

      @case ('pesquisa')
        {{-- separadas por outro bloco, cada uma leva o próprio título --}}
        @include('site.lattes-pesquisa', [
            'id' => $idPesquisa,
            'titulo' => count($chaves) === count($pesquisa) ? 'Pesquisa' : ($chaves[0] === 'linhas' ? 'Linhas de pesquisa' : 'Projetos'),
            'fechadas' => array_values(array_filter($chaves, $fechado)),
        ])
        @php $idPesquisa = false; @endphp
        @break

      @default
        @include('site.lattes-grupo', ['grupo' => $producao[$parte][0], 'tipos' => $producao[$parte][1], 'fechado' => $fechado($parte)])
    @endswitch
  @endforeach
</article>
@endsection

@section('javascripts_bottom')
@parent
<script>
  // quem chega pelo número do topo ou pelos atalhos encontra a lista já aberta, mesmo num bloco fechado
  function abrirLista() {
    const alvo = document.getElementById(decodeURIComponent(location.hash.slice(1)));
    if (!alvo) return;
    let aberto = false;
    for (let d = alvo.closest('details'); d; d = d.parentElement.closest('details')) { aberto ||= !d.open; d.open = true; }
    if (aberto) alvo.scrollIntoView();
  }
  window.addEventListener('hashchange', abrirLista);
  document.querySelectorAll('.lattes .numeros a, .lattes .indice a').forEach(a => a.addEventListener('click', () => setTimeout(abrirLista)));
  abrirLista();
</script>
@endsection
