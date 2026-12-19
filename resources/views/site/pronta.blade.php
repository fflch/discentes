@extends('site.layout')

{{-- Base das páginas prontas que não são o Lattes (hoje, a de cursos de extensão, copiada pelo extensao:sync).
     Espera @section('lista') e as variáveis $titulo, $atualizado (data da cópia), $vazia e $mensagem.
     $vazia: nenhum dos blocos escolhidos tem dados. --}}
@section('title', $titulo.' - '.$site->nome)

@section('styles')
@parent
<style>
  /* usa as cores da skin fflch; em outra skin valem as cores depois da vírgula */
  .pronta { --cor: var(--fflch-blue, #062b6f); --suave: var(--fflch-muted, #5d6a85); --linha: var(--fflch-line, #e3e8f1); margin-bottom: 3rem; max-width: 85ch; }
  .pronta h1 { font-size: 2.25rem; font-weight: 700; letter-spacing: -.02em; margin: 0 0 .25rem; color: var(--cor); }
  .pronta h2 { font-size: 1.35rem; font-weight: 700; letter-spacing: -.01em; margin: 2rem 0 .5rem; color: var(--cor); }
  .pronta .suave { color: var(--suave); }
  .pronta ul { list-style: none; margin: 0; padding: 0; }
  .pronta li { padding: .8rem 0; border-bottom: 1px solid var(--linha); overflow-wrap: anywhere; }
  .pronta li strong, .pronta li .suave { display: block; }
  .pronta li .suave { font-size: .95rem; }
  .pronta li a { text-decoration: underline; }
  .pronta h3 { font-size: 1.1rem; font-weight: 700; margin: 1.25rem 0 .25rem; color: var(--cor); }
  /* o que já terminou: uma linha por item, para caber muita coisa */
  .pronta .fonte { display: inline-block; margin-left: .35rem; padding: 0 .45rem; border-radius: .6rem; border: 1px solid var(--linha); font-size: .72rem; font-weight: 600; letter-spacing: .03em; color: var(--suave); vertical-align: .1em; }
  .pronta .historico { overflow-x: auto; }
  .pronta .historico table { width: 100%; border-collapse: collapse; font-size: .95rem; }
  .pronta .historico th { text-align: left; font-size: .8rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--suave); border-bottom: 2px solid var(--linha); padding: .4rem .75rem .4rem 0; }
  .pronta .historico td { vertical-align: top; border-bottom: 1px solid var(--linha); padding: .5rem .75rem .5rem 0; overflow-wrap: anywhere; }
  .pronta .historico tbody tr:hover { background: var(--fflch-blue-50, #eef2fa); }
  .pronta .historico .numero { white-space: nowrap; font-variant-numeric: tabular-nums; color: var(--cor); font-weight: 600; }
  .pronta .historico .tipo { white-space: nowrap; color: var(--suave); }
  .pronta .historico td a { text-decoration: underline; }
  /* celular: cada linha vira um item, com o ano à esquerda e o resto empilhado ao lado */
  @media (max-width: 575px) {
    .pronta .historico { overflow-x: visible; }
    .pronta .historico table, .pronta .historico tbody { display: block; overflow: visible; }
    .pronta .historico thead { display: none; }
    .pronta .historico tr { display: grid; grid-template-columns: auto 1fr; column-gap: .85rem; padding: .7rem 0; border-bottom: 1px solid var(--linha); }
    .pronta .historico td { border: 0; padding: 0; }
    .pronta .historico .numero { grid-row: 1 / span 3; }
    .pronta .historico td:not(.numero) { grid-column: 2; }
    .pronta .historico .tipo { white-space: normal; font-size: .9rem; margin-top: .15rem; }
  }
</style>
@endsection

@section('miolo')
<article class="pronta">
  <h1>{{ $titulo }}</h1>
  @if ($atualizado)
    <p class="suave">Atualizado em {{ $atualizado->format('d/m/Y') }}</p>
  @endif
  @if ($vazia)
    <p>{{ $mensagem }}</p>
  @else
    @yield('lista')
  @endif
</article>
@endsection
