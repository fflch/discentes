@extends('layout')

@section('styles')
@parent
<style>
  /* usa as cores da skin fflch; em outra skin valem as cores depois da vírgula */
  .discentes { --cor: var(--fflch-blue, #062b6f); --fundo: var(--fflch-blue-50, #eef2fa); --destaque: var(--fflch-accent, #fcb421); --suave: var(--fflch-muted, #5d6a85); --linha: var(--fflch-line, #e3e8f1); margin-bottom: 3rem; }
  .discentes .suave { color: var(--suave); }

  /* abertura: o que é o portal e quem pode criar página */
  .discentes .abertura { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr); gap: 2rem; background: var(--fundo); border-radius: 1rem; padding: 2.5rem; margin-bottom: 2.5rem; }
  .discentes .sobretitulo { display: inline-block; margin-bottom: .75rem; padding: .25rem .8rem; border-radius: 1rem; background: #fff; color: var(--cor); font-size: .85rem; font-weight: 600; letter-spacing: .02em; }
  .discentes h1 { font-size: 2.4rem; font-weight: 700; letter-spacing: -.02em; line-height: 1.15; margin: 0 0 1rem; color: var(--cor); }
  .discentes .proposta { font-size: 1.15rem; line-height: 1.6; max-width: 46ch; margin: 0; }
  .discentes .quem { align-self: center; background: #fff; border-radius: .9rem; padding: 1.5rem; box-shadow: 0 1px 2px rgba(6, 43, 111, .06); }
  .discentes .quem h2 { font-size: 1.1rem; font-weight: 700; color: var(--cor); margin: 0 0 .75rem; }
  .discentes .quem ul { list-style: none; margin: 0 0 1.25rem; padding: 0; }
  .discentes .quem li { display: flex; gap: .6rem; align-items: baseline; padding: .3rem 0; }
  .discentes .quem li i { color: var(--cor); width: 1.1rem; text-align: center; }
  .discentes .quem .btn { border-radius: 2rem; padding: .6rem 1.25rem; font-weight: 600; }
  .discentes .quem small { display: block; margin-top: .75rem; color: var(--suave); }

  /* lista */
  .discentes .topo-lista { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1.5rem; }
  .discentes .topo-lista h2 { font-size: 1.6rem; font-weight: 700; letter-spacing: -.01em; color: var(--cor); margin: 0; }
  .discentes .topo-lista h2 span { font-weight: 400; color: var(--suave); font-size: 1.1rem; }
  .discentes .busca { position: relative; flex: 0 1 26rem; }
  .discentes .busca svg { position: absolute; left: 1.1rem; top: 1.05rem; color: var(--suave); pointer-events: none; }
  .discentes .busca input { width: 100%; height: 3.1rem; padding: 0 1.25rem 0 2.9rem; font-size: 1.05rem; border: 1px solid var(--linha); border-radius: 2rem; background: #fff; }
  .discentes .busca input::placeholder { color: var(--suave); }
  .discentes .busca input:focus { outline: 0; border-color: var(--cor); box-shadow: 0 0 0 3px rgba(6, 43, 111, .15); }

  .discentes .alfabeto { display: flex; flex-wrap: wrap; gap: .3rem; list-style: none; margin: 0 0 1.75rem; padding: 0; }
  .discentes .alfabeto a, .discentes .alfabeto span { display: grid; place-items: center; width: 2.2rem; height: 2.2rem; border-radius: 50%; font-weight: 600; }
  .discentes .alfabeto a { background: var(--fundo); color: var(--cor); }
  .discentes .alfabeto a:hover, .discentes .alfabeto a:focus { background: var(--cor); color: #fff; text-decoration: none; }
  .discentes .alfabeto span { color: #c3cad8; }

  .discentes section { margin-bottom: 2rem; scroll-margin-top: 1rem; }
  .discentes h3 { font-size: 1.3rem; font-weight: 700; color: var(--cor); margin: 0 0 .75rem; padding-bottom: .35rem; border-bottom: 2px solid var(--linha); }
  .discentes .nomes { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(17rem, 1fr)); gap: .6rem; }
  .discentes .nomes li { position: relative; }
  .discentes .pessoa { display: flex; align-items: center; gap: .85rem; height: 100%; padding: .7rem .85rem; border: 1px solid var(--linha); border-radius: .8rem; color: inherit; line-height: 1.3; transition: border-color .15s, background .15s, transform .15s; }
  .discentes a.pessoa:hover, .discentes a.pessoa:focus { text-decoration: none; border-color: var(--cor); background: var(--fundo); }
  .discentes .iniciais { flex: 0 0 2.8rem; width: 2.8rem; height: 2.8rem; object-fit: cover; display: grid; place-items: center; border-radius: 50%; background: var(--fundo); color: var(--cor); font-size: .9rem; font-weight: 600; }
  .discentes a.pessoa:hover .iniciais { background: var(--destaque); color: var(--cor); }
  .discentes .nome { display: block; font-weight: 500; }
  .discentes a.pessoa:hover .nome { color: var(--cor); }
  .discentes .url { display: block; margin-top: .15rem; font-size: .8rem; color: var(--cor); overflow-wrap: anywhere; }
  .discentes .logar-como { position: absolute; right: .7rem; bottom: .55rem; padding: .15rem .6rem; font-size: .8rem; border: 1px solid var(--linha); border-radius: 1rem; background: #fff; color: var(--cor); }
  .discentes .logar-como:hover, .discentes .logar-como:focus { background: var(--destaque); border-color: var(--destaque); }
  .com-logar .pessoa { padding-bottom: 2.9rem; } /* espaço do botão, para não cobrir nomes longos */
  .discentes .ex { display: inline-flex; align-items: center; gap: .5rem; border-radius: 2rem; padding: .55rem 1.2rem; font-weight: 600; }
  .discentes .vazio { padding: 2.5rem; text-align: center; border: 2px dashed var(--linha); border-radius: 1rem; color: var(--suave); }
  .discentes [hidden] { display: none !important; }

  /* números: discentes com vínculo ativo e quantos têm página */
  .discentes .numeros { display: grid; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); gap: 1rem; margin: 0 0 2.5rem; padding: 0; }
  .discentes .numeros div { padding: 1.1rem 1.25rem; border-radius: .9rem; background: var(--fundo); }
  .discentes .numeros dt { order: 2; font-weight: 400; color: var(--suave); font-size: .95rem; }
  .discentes .numeros div { display: flex; flex-direction: column; }
  .discentes .numeros dd { order: 1; margin: 0; font-size: 2rem; font-weight: 700; line-height: 1.1; color: var(--cor); font-variant-numeric: tabular-nums; }
  .discentes .numeros small { order: 3; margin-top: .35rem; color: var(--cor); font-size: .9rem; font-weight: 600; }
  @media (min-width: 992px) { .discentes .numeros { grid-template-columns: repeat(3, minmax(0, 1fr)); } } /* duas linhas de três */
  .discentes .numeros a { color: inherit; }
  .discentes .numeros a:hover, .discentes .numeros a:focus { text-decoration: underline; text-decoration-color: var(--destaque); text-decoration-thickness: 3px; text-underline-offset: .2em; }

  @media (max-width: 991px) {
    .discentes .abertura { grid-template-columns: minmax(0, 1fr); padding: 1.75rem 1.25rem; gap: 1.5rem; }
    .discentes h1 { font-size: 1.8rem; }
    .discentes .busca { flex: 1 1 100%; }
    .discentes .logar-como { padding: .35rem .8rem; }
  }
  @media (prefers-reduced-motion: no-preference) { html { scroll-behavior: smooth; } }
</style>
@endsection

@section('content')
@php
  $logarComo = Route::has('SenhaunicaLoginAs') && Gate::allows('admin');
  $unidade = config('discentes.unidade');
  $pagina = ltrim(request()->getPathInfo(), '/'); // o tema usa <base>, que mudaria o destino de "#..."
  $ex = $ex ?? false; // true na lista de ex-discentes (quem já perdeu o vínculo)
  $exDiscentes = $exDiscentes ?? 0;
@endphp
@if ($logarComo)
  {{-- mesma rota do loginas da senhaunica-socialite; cada botão envia o codpes do dono do site --}}
  <form id="logar-como" method="post" action="{{ route('SenhaunicaLoginAs') }}">@csrf</form>
@endif
<div class="discentes{{ $logarComo ? ' com-logar' : '' }}">
  @if ($ex)
  <div class="abertura">
    <div>
      <span class="sobretitulo">Pesquisa discente · {{ $unidade }}</span>
      <h1>Páginas de ex-discentes</h1>
      <p class="proposta">Páginas de quem já concluiu a pós-graduação ou a iniciação científica na {{ $unidade }}.
        Elas continuam no ar com a pesquisa desenvolvida, mas não são mais alteradas.</p>
    </div>
    <aside class="quem">
      <a class="btn btn-outline-primary ex" href="{{ route('home') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Páginas de discentes</a>
    </aside>
  </div>
  @else
  <div class="abertura">
    <div>
      <span class="sobretitulo">Pesquisa discente · {{ $unidade }}</span>
      <h1>Páginas de discentes de pós-graduação e de iniciação científica</h1>
      <p class="proposta">Este portal é uma <strong>vitrine</strong>: cada discente pode ter a sua página para divulgar a pesquisa que desenvolve
        na pós-graduação ou na iniciação científica, com publicações, trabalhos, apresentações e o currículo Lattes.</p>
    </div>
    <aside class="quem" aria-labelledby="quem-pode">
      <h2 id="quem-pode">Quem pode criar uma página</h2>
      <ul>
        <li><i class="fas fa-graduation-cap" aria-hidden="true"></i> <span>Discentes de <strong>pós-graduação</strong> (mestrado ou doutorado) da {{ $unidade }}</span></li>
        <li><i class="fas fa-flask" aria-hidden="true"></i> <span>Discentes de graduação da {{ $unidade }} com <strong>iniciação científica</strong> na {{ $unidade }}</span></li>
      </ul>
      @auth
        @can('configurar-site')
          <a class="btn btn-success" href="{{ route('assistente') }}"><i class="fas fa-cog"></i> Configurar minha página</a>
        @endcan
      @else
        <a class="btn btn-success" href="{{ route('login') }}"><i class="fas fa-sign-in-alt"></i> Entrar com a senha única e criar minha página</a>
      @endauth
      <small>É preciso ter o vínculo ativo. Ao terminar o curso ou a IC, a página continua no ar, na lista de ex-discentes, mas não pode mais ser alterada.</small>
    </aside>
  </div>

  @php
    $n = fn ($v) => number_format($v, 0, ',', '.');
    $comPagina = fn ($v) => $v === 1 ? '1 com página' : $n($v).' com página';
    // porcentagem de um total; abaixo de 1%, com uma casa decimal
    $porcento = function ($parte, $todo) {
        $p = $todo ? 100 * $parte / $todo : 0;

        return number_format($p, $p > 0 && $p < 1 ? 1 : 0, ',', '.').'%';
    };
  @endphp
  {{-- só discentes com vínculo ativo: quem conclui o curso ou a IC sai destes números --}}
  <dl class="numeros" aria-label="Números do portal">
    <div>
      <dt>discentes de pós-graduação</dt>
      <dd>{{ $n($numeros['pos']['discentes']) }}</dd>
      <small>{{ $comPagina($numeros['pos']['paginas']) }}</small>
    </div>
    <div>
      <dt>discentes de iniciação científica</dt>
      <dd>{{ $n($numeros['ic']['discentes']) }}</dd>
      <small>{{ $comPagina($numeros['ic']['paginas']) }}</small>
    </div>
    <div>
      <dt>páginas publicadas</dt>
      <dd>{{ $n($total) }}</dd>
      <small>{{ $n($numeros['pos']['paginas']) }} de pós · {{ $n($numeros['ic']['paginas']) }} de IC</small>
    </div>
    @if ($extensao['pessoas'])
    <div>
      <dt>{{ $extensao['pessoas'] === 1 ? 'discente de pós ministra ou ministrou' : 'discentes de pós ministram ou ministraram' }} cursos de extensão</dt>
      <dd><a href="{{ route('extensao') }}">{{ $n($extensao['pessoas']) }}</a></dd>
      <small><a href="{{ route('extensao') }}">{{ $porcento($extensao['pessoas'], $numeros['pos']['discentes']) }} dos discentes de pós · ver os cursos</a></small>
    </div>
    @endif
    {{-- fizeram e concluíram com aprovação algum curso de extensão, sobre os discentes com vínculo de cada categoria --}}
    @foreach (['pos' => 'de pós', 'ic' => 'de IC'] as $cat => $de)
      @php $fizeram = (int) ($fizeramExtensao[$cat] ?? 0); @endphp
      @if ($fizeram)
      <div>
        <dt>{{ $fizeram === 1 ? "discente {$de} fez" : "discentes {$de} fizeram" }} cursos de extensão</dt>
        <dd>{{ $n($fizeram) }}</dd>
        <small>{{ $porcento($fizeram, $numeros[$cat]['discentes']) }} dos discentes {{ $de }}</small>
      </div>
      @endif
    @endforeach
  </dl>
  @endif

  <div class="topo-lista">
    <h2>{{ $ex ? 'Ex-discentes' : 'Páginas de discentes' }} <span>{{ $total }}</span></h2>
    @if (! $ex && $exDiscentes)
      <a class="btn btn-outline-primary ex" href="{{ route('ex-discentes') }}"><i class="fas fa-user-graduate" aria-hidden="true"></i> Páginas de ex-discentes</a>
    @endif
    @if ($total)
      <div class="busca">
        <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="7.5" cy="7.5" r="5.5"/><path d="M12 12l4.5 4.5"/></svg>
        <input type="search" id="busca" placeholder="Buscar por nome" aria-label="Buscar por nome" autocomplete="off">
      </div>
    @endif
  </div>

  @if (! $total)
    <p class="vazio">Ainda não há páginas de discentes. Crie a primeira!</p>
  @else
    <nav aria-label="Iniciais dos nomes">
      <ul class="alfabeto">
        @foreach (range('A', 'Z') as $letra)
          <li>
            @if ($letras->has($letra))
              <a href="{{ $pagina }}#letra-{{ $letra }}">{{ $letra }}</a>
            @else
              <span aria-hidden="true">{{ $letra }}</span>
            @endif
          </li>
        @endforeach
      </ul>
    </nav>

    <p id="nada" class="suave" role="status" hidden>Nenhuma página encontrada com esse nome.</p>
    @foreach ($letras as $letra => $sites)
      <section id="letra-{{ $letra }}">
        <h3>{{ $letra }}</h3>
        <ul class="nomes">
          @foreach ($sites as $site)
            @php $url = route('site', $site->endereco->slug); @endphp
            <li>
              <a class="pessoa" href="{{ $url }}">
                @include('partials.bolinha', ['nome' => $site->nome, 'foto' => $site->foto])
                <span>
                  <span class="nome">{{ $site->nome }}</span>
                  {{-- sem o https://, para caber no cartão --}}
                  <span class="url">{{ Str::after($url, '://') }}</span>
                </span>
              </a>
              @if ($logarComo)
                <button class="logar-como" form="logar-como" name="codpes" value="{{ $site->codpes }}" aria-label="Logar como {{ $site->nome }}">Logar como</button>
              @endif
            </li>
          @endforeach
        </ul>
      </section>
    @endforeach
  @endif
</div>
@endsection

@section('javascripts_bottom')
@parent
<script>
  (() => {
    const busca = document.getElementById('busca');
    if (!busca) return;

    // Filtra por nome (sem diferenciar acentos nem maiúsculas); esconde as letras que ficarem vazias
    const raiz = document.querySelector('.discentes');
    const simples = t => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    const itens = [...raiz.querySelectorAll('.nomes li')].map(li => [li, simples(li.querySelector('.nome').textContent)]);
    const filtrar = () => {
      const partes = simples(busca.value).split(/\s+/).filter(Boolean);
      itens.forEach(([li, nome]) => li.hidden = !partes.every(p => nome.includes(p)));
      raiz.querySelectorAll('section').forEach(s => s.hidden = !s.querySelector('li:not([hidden])'));
      document.getElementById('nada').hidden = itens.some(([li]) => !li.hidden);
    };
    busca.addEventListener('input', filtrar);
    filtrar(); // o navegador pode manter o texto ao voltar para a página
  })();
</script>
@endsection
