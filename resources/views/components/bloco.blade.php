{{--
  Um bloco de página automática com título. Aberto, é uma <section> com <h2>; fechado ($fechado), vem só o título
  e o visitante clica para abrir (sites.secoes_prontas[$tipo]['fechadas']). $total aparece ao lado do título fechado.
  Os outros atributos (id, class) vão para a <section> ou o <details>.
--}}
@props(['titulo', 'fechado' => false, 'total' => null])
{{-- o estilo antes do bloco: depois, separaria dois fechados seguidos --}}
@once
<style>
  /* usa as cores da página (.lattes, .pronta); sem elas, as da skin fflch */
  /* fechados seguidos formam uma lista, entre linhas */
  details.recolhe { margin: 1.25rem 0 2rem; border-top: 1px solid var(--linha, #e3e8f1); border-bottom: 1px solid var(--linha, #e3e8f1); }
  details.recolhe:has(+ details.recolhe) { margin-bottom: 0; }
  details.recolhe + details.recolhe { margin-top: 0; border-top: 0; }
  details.recolhe > summary { display: flex; align-items: center; gap: .75rem; padding: 1rem 0; list-style: none; cursor: pointer; }
  details.recolhe > summary::-webkit-details-marker { display: none; }
  details.recolhe > summary h2 { margin: 0; }
  details.recolhe .total { padding: .1rem .65rem; border-radius: 1rem; background: var(--fundo, var(--fflch-blue-50, #eef2fa)); color: var(--cor, #062b6f); font-size: .85rem; font-weight: 600; font-variant-numeric: tabular-nums; }
  details.recolhe .seta { flex: 0 0 auto; display: grid; place-items: center; width: 2.25rem; height: 2.25rem; margin-left: auto; border: 1px solid var(--linha, #e3e8f1); border-radius: 50%; color: var(--cor, #062b6f); font-size: .8rem; transition: transform .25s ease, background-color .15s, color .15s, border-color .15s; }
  details.recolhe > summary:hover .seta { background: var(--cor, #062b6f); border-color: var(--cor, #062b6f); color: #fff; }
  details.recolhe > summary:hover h2 { text-decoration: underline; text-decoration-color: var(--destaque, var(--fflch-accent, #fcb421)); text-decoration-thickness: 3px; text-underline-offset: .25em; }
  details.recolhe > summary:focus-visible { outline: 3px solid var(--destaque, var(--fflch-accent, #fcb421)); outline-offset: 2px; border-radius: .25rem; }
  details.recolhe[open] .seta { transform: rotate(180deg); }
  details.recolhe[open] > .recolhe-corpo { padding-bottom: 1.25rem; animation: recolhe-abrir .25s ease-out; }
  @keyframes recolhe-abrir { from { opacity: 0; transform: translateY(-.4rem); } to { opacity: 1; transform: none; } }
  @media (prefers-reduced-motion: reduce) { details.recolhe .seta, details.recolhe[open] > .recolhe-corpo { transition: none; animation: none; } }
  @media print { details.recolhe .seta { display: none; } }
</style>
@endonce
@if ($fechado)
  <details {{ $attributes->class('recolhe') }}>
    <summary>
      <h2>{{ $titulo }}</h2>
      @if ($total !== null) <span class="total">{{ $total }}</span> @endif
      <span class="seta" aria-hidden="true"><i class="fas fa-chevron-down"></i></span>
    </summary>
    <div class="recolhe-corpo">{{ $slot }}</div>
  </details>
@else
  <section {{ $attributes }}>
    <h2>{{ $titulo }}</h2>
    {{ $slot }}
  </section>
@endif
