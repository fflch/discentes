{{-- Estilos comuns às telas do admin --}}
<style>
  .admin { --cor: var(--fflch-blue, #062b6f); --fundo: var(--fflch-blue-50, #eef2fa); --suave: var(--fflch-muted, #5d6a85); --linha: var(--fflch-line, #e3e8f1); margin-bottom: 3rem; }
  .admin h1 { font-size: 1.9rem; font-weight: 700; letter-spacing: -.02em; color: var(--cor); margin: 0 0 .35rem; }
  .admin .explica { color: var(--suave); max-width: 75ch; }
  .admin .resumo { display: grid; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); gap: 1rem; margin: 1.5rem 0; }
  .admin .resumo div { padding: 1.1rem 1.25rem; border-radius: .9rem; background: var(--fundo); }
  .admin .resumo strong { display: block; font-size: 2rem; font-weight: 700; line-height: 1.1; color: var(--cor); font-variant-numeric: tabular-nums; }
  .admin .resumo span { color: var(--suave); font-size: .9rem; }
  .admin .ferramentas { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; margin-bottom: 1rem; }
  .admin .ferramentas input[type=search] { flex: 1 1 18rem; max-width: 28rem; border-radius: 2rem; padding-left: 1rem; }
  .admin .filtro .btn, .admin .filtro-lattes { border-radius: 2rem; }
  .admin .lattes-resumo { padding: .7rem 1rem; border-radius: .7rem; background: #e8f7ee; color: #14532d; }
  .admin .lattes-resumo i { margin-right: .35rem; }
  .admin table { font-size: .95rem; }
  .admin th { font-size: .8rem; text-transform: uppercase; letter-spacing: .04em; color: var(--suave); border-top: 0 !important; white-space: nowrap; }
  .admin td { vertical-align: middle !important; overflow-wrap: anywhere; }
  .admin .numero { font-variant-numeric: tabular-nums; white-space: nowrap; }
  .admin .pessoa { display: flex; align-items: center; gap: .75rem; }
  .admin .iniciais { display: inline-grid; place-items: center; flex: 0 0 2.4rem; width: 2.4rem; height: 2.4rem; border-radius: 50%; object-fit: cover; background: var(--fundo); color: var(--cor); font-size: .85rem; font-weight: 600; }
  .admin .categoria { display: inline-block; padding: .15rem .6rem; border-radius: 1rem; font-size: .8rem; font-weight: 600; white-space: nowrap; }
  .admin .categoria-pos { background: #e7f0ff; color: #1d4ed8; }
  .admin .categoria-ic { background: #e8f7ee; color: #15803d; }
  .admin .barra { height: .5rem; min-width: 6rem; border-radius: 1rem; background: var(--linha); overflow: hidden; }
  .admin .barra span { display: block; height: 100%; background: var(--cor); }
  .admin .barra.cheia span { background: #dc3545; }
  .admin ul.paginas { list-style: none; margin: 0; padding: 0; }
  .admin .bandeira { vertical-align: -2px; border-radius: 2px; box-shadow: 0 0 0 1px rgba(0,0,0,.12); } /* páginas em outros idiomas */
  .admin [hidden] { display: none !important; }
  /* no celular cada linha da tabela vira um bloco */
  @media (max-width: 767px) {
    .admin thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
    .admin table, .admin tbody, .admin tr, .admin td { display: block; }
    .admin tr { border: 1px solid #dee2e6; border-radius: .5rem; padding: .75rem; margin-bottom: .75rem; }
    .admin td { border: 0 !important; padding: .3rem 0 !important; }
    .admin td[data-nome]::before { content: attr(data-nome) ": "; color: #6c757d; }
  }
</style>
