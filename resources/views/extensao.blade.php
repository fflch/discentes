@extends('layout')

{{-- Pública: o inverso da página de extensão de cada aluno. Cada curso, com os discentes de pós que o ministraram (ExtensaoPorCurso). --}}
@section('styles')
@parent
<style>
  .cursos-extensao { --cor: var(--fflch-blue, #062b6f); --fundo: var(--fflch-blue-50, #eef2fa); --destaque: var(--fflch-accent, #fcb421); --suave: var(--fflch-muted, #5d6a85); --linha: var(--fflch-line, #e3e8f1); margin-bottom: 3rem; }
  .cursos-extensao .suave { color: var(--suave); }
  .cursos-extensao .abertura { background: var(--fundo); border-radius: 1rem; padding: 2.5rem; margin-bottom: 2rem; }
  .cursos-extensao .sobretitulo { display: inline-block; margin-bottom: .75rem; padding: .25rem .8rem; border-radius: 1rem; background: #fff; color: var(--cor); font-size: .85rem; font-weight: 600; letter-spacing: .02em; }
  .cursos-extensao h1 { font-size: 2.4rem; font-weight: 700; letter-spacing: -.02em; line-height: 1.15; margin: 0 0 1rem; color: var(--cor); }
  .cursos-extensao .proposta { font-size: 1.15rem; line-height: 1.6; max-width: 60ch; margin: 0 0 1.25rem; }
  .cursos-extensao .voltar { border-radius: 2rem; padding: .5rem 1.1rem; font-weight: 600; }
  .cursos-extensao h2 { font-size: 1.5rem; font-weight: 700; color: var(--cor); margin: 2rem 0 .5rem; padding-bottom: .35rem; border-bottom: 2px solid var(--linha); }
  .cursos-extensao h2 span { font-weight: 400; color: var(--suave); font-size: 1.05rem; }
  .cursos-extensao ol { list-style: none; margin: 0; padding: 0; }
  .cursos-extensao .curso { display: grid; grid-template-columns: 4rem minmax(0, 1fr); column-gap: 1rem; padding: 1rem 0; border-bottom: 1px solid var(--linha); }
  .cursos-extensao .ano { font-weight: 700; color: var(--cor); font-variant-numeric: tabular-nums; }
  .cursos-extensao .curso h3 { font-size: 1.1rem; font-weight: 600; margin: 0 0 .2rem; overflow-wrap: anywhere; }
  .cursos-extensao .curso h3 a { color: inherit; text-decoration: underline; text-decoration-color: var(--linha); text-underline-offset: .2em; }
  .cursos-extensao .curso h3 a:hover, .cursos-extensao .curso h3 a:focus { color: var(--cor); text-decoration-color: var(--destaque); }
  .cursos-extensao .detalhes { font-size: .9rem; margin: 0 0 .5rem; }
  .cursos-extensao .ministrantes { display: flex; flex-wrap: wrap; gap: .4rem; margin: 0; padding: 0; list-style: none; }
  .cursos-extensao .ministrantes li { display: inline-block; padding: .2rem .75rem; border-radius: 1rem; background: var(--fundo); font-size: .92rem; }
  .cursos-extensao .ministrantes a { color: var(--cor); font-weight: 600; }
  .cursos-extensao .ministrantes a:hover, .cursos-extensao .ministrantes a:focus { text-decoration: underline; text-decoration-color: var(--destaque); text-decoration-thickness: 2px; }
  .cursos-extensao .ministrantes small { margin-left: .35rem; color: var(--suave); white-space: nowrap; }
  @media (max-width: 575px) {
    .cursos-extensao .abertura { padding: 1.75rem 1.25rem; }
    .cursos-extensao h1 { font-size: 1.8rem; }
    .cursos-extensao .curso { grid-template-columns: 3rem minmax(0, 1fr); column-gap: .75rem; }
  }
</style>
@endsection

@section('content')
@php
  $unidade = config('discentes.unidade');
  $data = fn ($d) => Illuminate\Support\Carbon::parse($d)->format('d/m/Y');
  $grupos = collect($cursos)->groupBy(fn ($c) => $c['andamento'] ? 'andamento' : 'encerrados');
  $titulos = ['andamento' => 'Em andamento', 'encerrados' => 'Já realizados'];
@endphp
<div class="cursos-extensao">
  <div class="abertura">
    <span class="sobretitulo">Pesquisa discente · {{ $unidade }}</span>
    <h1>Cursos de extensão ministrados por discentes de pós-graduação</h1>
    <p class="proposta">{{ $pessoas === 1 ? '1 discente de pós-graduação com vínculo ativo ministra ou ministrou' : number_format($pessoas, 0, ',', '.').' discentes de pós-graduação com vínculo ativo ministram ou ministraram' }}
      cursos de cultura e extensão da {{ $unidade }}.
      O nome leva à página de cada discente, quando há uma publicada.</p>
    <a class="btn btn-outline-primary voltar" href="{{ route('home') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Páginas de discentes</a>
  </div>

  @foreach (['andamento', 'encerrados'] as $grupo)
    @continue(! isset($grupos[$grupo]))
    <h2>{{ $titulos[$grupo] }} <span>{{ count($grupos[$grupo]) }}</span></h2>
    <ol>
      @foreach ($grupos[$grupo] as $c)
        <li class="curso">
          <span class="ano" title="de {{ $data($c['inicio']) }} a {{ $data($c['fim']) }}">{{ substr($c['fim'], 0, 4) }}</span>
          <div>
            <h3>
              @if ($url = App\Models\Extensao::linkApolo($c))
                <a href="{{ $url }}" target="_blank" rel="noopener">{{ $c['nome'] }}</a>
              @else
                {{ $c['nome'] }}
              @endif
            </h3>
            <p class="detalhes suave">
              {{ implode(' · ', array_filter([
                  $c['modalidade'],
                  $c['a_distancia'] ? 'A distância' : 'Presencial',
                  'de '.$data($c['inicio']).' a '.$data($c['fim']),
              ])) }}
            </p>
            <ul class="ministrantes" aria-label="Ministrantes">
              @foreach ($c['ministrantes'] as $m)
                <li>
                  @if ($m['url'])
                    <a href="{{ $m['url'] }}">{{ $m['nome'] }}</a>
                  @else
                    <span>{{ $m['nome'] }}</span>
                  @endif
                  @if ($m['papeis'])<small>{{ implode(' e ', $m['papeis']) }}</small>@endif
                </li>
              @endforeach
            </ul>
          </div>
        </li>
      @endforeach
    </ol>
  @endforeach
</div>
@endsection
