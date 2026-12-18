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
  // na ordem de ESTATISTICAS; cada número leva à lista de onde foi contado
  $numeros = array_filter(array_map(fn ($n) => $lattes->estatisticas[$n] ?? 0, array_combine($n = array_keys(App\Support\LattesXml::ESTATISTICAS), $n)));
  $pagina = ltrim(request()->getPathInfo(), '/'); // o tema usa <base>, que mudaria o destino de "#..."
  $pesquisa = ($lattes->perfil['linhas'] ?? []) || ($lattes->perfil['projetos'] ?? []);
  $series = App\Support\LattesSeries::montar($lattes->producao, now()->year);
  $nuvens = $lattes->perfil['nuvens'] ?? []; // vazio nas cópias anteriores à versão 3 da extração
  $temNuvens = ($nuvens['palavras'] ?? []) || ($nuvens['coautores'] ?? []);
  $indice = array_merge($series ? ['Ao longo dos anos'] : [], $temNuvens ? ['Temas e coautorias'] : [], $pesquisa ? ['Pesquisa'] : [], array_keys($lattes->producao ?? []));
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

  @if ($numeros)
    <dl class="numeros">
      @foreach ($numeros as $nome => $total)
        <div>
          <dt>{{ $nome }}</dt>
          <dd><a href="{{ $pagina }}#{{ Str::slug(implode(' ', array_filter(App\Support\LattesXml::ESTATISTICAS[$nome]))) }}" aria-label="{{ $nome }}: {{ $total }}. Ver a lista">{{ $total }}</a></dd>
        </div>
      @endforeach
    </dl>
  @endif

  @if ($indice)
    <nav class="indice" aria-label="Seções do currículo">
      @foreach ($indice as $nome)
        <a href="{{ $pagina }}#{{ Str::slug($nome) }}">{{ $nome }}</a>
      @endforeach
    </nav>
  @endif

  <div class="row">
    @if ($lattes->resumo || $lattes->premios)
      <div class="col-lg-7">
        @if ($lattes->resumo)
          <section>
            <h2>Resumo</h2>
            <p class="resumo">{!! nl2br(e($lattes->resumo)) !!}</p>
          </section>
        @endif
        @if ($lattes->premios)
          <section>
            <h2>Prêmios e títulos</h2>
            <ul class="premios">
              {{-- do mais recente para o mais antigo --}}
              @foreach (array_reverse($lattes->premios) as $p)
                <li><span class="ano">{{ $p['ano'] }}</span> <span>{{ $p['nome'] }}</span></li>
              @endforeach
            </ul>
          </section>
        @endif
      </div>
    @endif

    @if ($lattes->formacao)
      <section class="col-lg-5">
        <h2>Formação acadêmica</h2>
        <ol class="formacao">
          @foreach ($lattes->formacao as $f)
            <li>
              <strong>{{ $f['titulo'] }}{{ $f['curso'] ? ' em '.$f['curso'] : '' }}</strong>
              <span class="suave">{{ implode(', ', array_filter([$f['instituicao'], $f['ano'], $f['situacao'] ?? null])) }}</span>
            </li>
          @endforeach
        </ol>
      </section>
    @endif
  </div>

  @if ($lattes->perfil['areas'] ?? [])
    <section>
      <h2>Áreas de atuação</h2>
      <ul class="etiquetas">
        @foreach ($lattes->perfil['areas'] as $area)
          <li>{{ $area }}</li>
        @endforeach
      </ul>
      @if ($lattes->perfil['idiomas'])
        <p class="suave">Idiomas: {{ implode(', ', $lattes->perfil['idiomas']) }}</p>
      @endif
    </section>
  @endif

  @includeWhen($series, 'site.lattes-graficos')
  @includeWhen($temNuvens, 'site.lattes-nuvens')
  @include('site.lattes-producao')
</article>
@endsection

@section('javascripts_bottom')
@parent
<script>
  // quem chega pelo número do topo encontra a lista já aberta
  function abrirLista() {
    const alvo = document.getElementById(decodeURIComponent(location.hash.slice(1)));
    if (alvo && alvo.tagName === 'DETAILS') { alvo.open = true; alvo.scrollIntoView(); }
  }
  window.addEventListener('hashchange', abrirLista);
  document.querySelectorAll('.lattes .numeros a').forEach(a => a.addEventListener('click', () => setTimeout(abrirLista)));
  abrirLista();
</script>
@endsection
