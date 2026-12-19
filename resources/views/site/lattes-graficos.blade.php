{{-- Colunas por ano, todas com o mesmo período. Recebe $series (App\Support\LattesSeries) e $fechado (só o título, até o visitante abrir). --}}
@php
  $total = $series['fim'] - $series['inicio'] + 1;
  $passo = $total > 25 ? 10 : 5;
@endphp
<style>
  .lattes .graficos { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, max(19rem, 50% - 3rem)), 1fr)); gap: 2rem 3rem; }
  .lattes .grafico { margin: 0; min-width: 0; }
  .lattes .grafico h3 { font-size: 1.05rem; font-weight: 600; margin: 0; }
  .lattes .grafico .leitura { min-height: 2.6em; margin: .15rem 0 0; font-size: .9rem; line-height: 1.3; color: var(--suave); }
  .lattes .grafico .leitura strong { color: var(--fflch-ink, #24272b); }
  .lattes .colunas { display: flex; height: 8rem; padding-top: 1.25rem; border-bottom: 1px solid var(--linha); }
  .lattes .colunas > span { position: relative; flex: 1 1 0; min-width: 0; display: flex; align-items: flex-end; justify-content: center; padding: 0 1px; }
  .lattes .colunas i { display: block; width: 100%; max-width: 1.5rem; min-height: 3px; border-radius: 3px 3px 0 0; background: var(--cor); transition: opacity .15s; }
  .lattes .colunas .parcial i { background: var(--fundo); box-shadow: inset 0 0 0 1.5px var(--cor); }
  .lattes .colunas b { position: absolute; left: 50%; transform: translate(-50%, -.2rem); font-size: .8rem; font-weight: 600; line-height: 1; color: var(--fflch-ink, #24272b); }
  .lattes .graficos.lendo .colunas > span:not(.ativo) i { opacity: .3; }
  .lattes .eixo { position: relative; height: 1.3rem; font-size: .78rem; color: var(--suave); font-variant-numeric: tabular-nums; }
  .lattes .eixo span { position: absolute; top: .25rem; transform: translateX(-50%); }
  .lattes .nota { margin: 1rem 0 0; font-size: .85rem; color: var(--suave); }
  .lattes .tabela { border: 0; }
  .lattes .tabela summary { padding: .35rem 0; font-size: .9rem; font-weight: 500; }
  .lattes .tabela div { max-height: 22rem; overflow: auto; }
  .lattes .tabela table { width: 100%; font-size: .9rem; font-variant-numeric: tabular-nums; }
  .lattes .tabela th, .lattes .tabela td { padding: .3rem .6rem; text-align: right; border-bottom: 1px solid var(--linha); }
  .lattes .tabela th:first-child { text-align: left; }
  @media print { .lattes .colunas i { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
</style>
<x-bloco id="ao-longo-dos-anos" titulo="Ao longo dos anos" :fechado="$fechado ?? false">
  <div class="graficos">
    @foreach ($series['graficos'] as $titulo => $g)
      <figure class="grafico">
        <figcaption>
          <h3>{{ $titulo }}</h3>
          <p class="leitura" data-resumo="{{ $g['resumo'] }}">{{ $g['resumo'] }}</p>
        </figcaption>
        <div class="colunas" role="img" aria-label="{{ $titulo }} por ano, de {{ $series['inicio'] }} a {{ $series['fim'] }}. Maior valor: {{ $g['maximo'] }} em {{ $g['pico'] }}.">
          @foreach ($g['anos'] as $ano => $a)
            <span data-ano="{{ $ano }}" data-texto="{{ $a['texto'] }}" @class(['parcial' => $ano === $series['fim']])>
              @if ($a['total'])
                @if ($ano === $g['pico'])
                  <b style="bottom: 100%; margin-bottom: -.05rem">{{ $a['total'] }}</b>
                @endif
                <i style="height: {{ round(100 * $a['total'] / $g['maximo'], 1) }}%"></i>
              @endif
            </span>
          @endforeach
        </div>
        <div class="eixo" aria-hidden="true">
          @for ($ano = (int) ceil($series['inicio'] / $passo) * $passo; $ano <= $series['fim']; $ano += $passo)
            <span style="left: {{ round(100 * ($ano - $series['inicio'] + .5) / $total, 2) }}%">{{ $ano }}</span>
          @endfor
        </div>
      </figure>
    @endforeach
  </div>
  <p class="nota">
    Cada gráfico tem a própria escala; o número marca o maior valor. {{ $series['fim'] }}, só com contorno, ainda não terminou.
    @if ($series['fora'])
      {{ $series['fora'] === 1 ? '1 registro' : $series['fora'].' registros' }} fora do período {{ $series['inicio'] }}–{{ $series['fim'] }} {{ $series['fora'] === 1 ? 'aparece' : 'aparecem' }} só nas listas.
    @endif
  </p>
  <details class="tabela">
    <summary>Ver em tabela</summary>
    <div>
      <table>
        <thead><tr><th scope="col">Ano</th>@foreach ($series['graficos'] as $titulo => $g)<th scope="col">{{ $titulo }}</th>@endforeach</tr></thead>
        <tbody>
          @for ($ano = $series['fim']; $ano >= $series['inicio']; $ano--)
            <tr><th scope="row">{{ $ano }}</th>@foreach ($series['graficos'] as $g)<td>{{ $g['anos'][$ano]['total'] }}</td>@endforeach</tr>
          @endfor
        </tbody>
      </table>
    </div>
  </details>
</x-bloco>
<script>
  // passar o mouse (ou tocar) em um ano mostra esse ano em todos os gráficos
  (() => {
    const raiz = document.querySelector('.lattes .graficos');
    const ler = ano => {
      raiz.classList.toggle('lendo', !!ano);
      raiz.querySelectorAll('.grafico').forEach(g => {
        const leitura = g.querySelector('.leitura');
        leitura.textContent = ano ? '' : leitura.dataset.resumo;
        g.querySelectorAll('.colunas > span').forEach(c => {
          const ativo = c.dataset.ano === ano;
          c.classList.toggle('ativo', ativo);
          if (ativo) {
            const forte = document.createElement('strong');
            forte.textContent = ano;
            leitura.append(forte, ': ' + c.dataset.texto);
          }
        });
      });
    };
    raiz.addEventListener('pointerover', e => ler(e.target.closest('[data-ano]')?.dataset.ano));
    raiz.addEventListener('pointerleave', e => { if (e.pointerType === 'mouse') ler(); });
  })();
</script>
