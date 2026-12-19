{{-- Visual dos passos a passo (configuracoes/assistente e configuracoes/idiomas) --}}
<style>
  /* usa as cores da skin fflch; em outra skin valem as cores depois da vírgula */
  .assistente { --cor: var(--fflch-blue, #062b6f); --fundo: var(--fflch-blue-50, #eef2fa); --suave: var(--fflch-muted, #5d6a85); --linha: var(--fflch-line, #e3e8f1); max-width: 52rem; margin: 0 auto 3rem; }
  .assistente .passos { display: flex; gap: .4rem; list-style: none; margin: 0 0 2rem; padding: 0; }
  .assistente .passos li { flex: 1; }
  .assistente .passos a { display: block; padding-top: .5rem; border-top: 4px solid var(--linha); color: var(--suave); font-size: .9rem; }
  .assistente .passos .feito a { border-color: var(--cor); }
  .assistente .passos [aria-current] { border-color: var(--cor); color: var(--cor); font-weight: 700; }
  .assistente h1 { font-size: 1.9rem; font-weight: 700; letter-spacing: -.02em; color: var(--cor); margin: 0 0 .5rem; }
  .assistente .explica { font-size: 1.05rem; color: var(--suave); margin-bottom: 1.5rem; max-width: 65ch; }
  .assistente .escolhas { border: 0; margin: 0 0 1.25rem; padding: 0; display: grid; gap: .6rem; }
  .assistente .escolhas label { display: flex; gap: .75rem; align-items: center; margin: 0; padding: 1rem 1.1rem; border: 1px solid var(--linha); border-radius: .8rem; cursor: pointer; }
  .assistente .escolhas label:hover, .assistente .escolhas label:focus-within { border-color: var(--cor); background: var(--fundo); }
  .assistente .sugestoes { display: flex; flex-wrap: wrap; gap: .6rem; margin-bottom: 1.5rem; }
  .assistente .sugestoes a { padding: .6rem 1.1rem; border-radius: 2rem; background: var(--fundo); color: var(--cor); font-weight: 500; }
  .assistente .sugestoes a:hover, .assistente .sugestoes a:focus { background: var(--cor); color: #fff; text-decoration: none; }
  .assistente .pagina-livre { margin-bottom: 1.5rem; }
  .assistente .pagina-livre label { font-weight: 500; }
  .assistente .pagina-livre .form-control { flex: 1 1 16rem; max-width: 28rem; }
  .assistente .prontas { list-style: none; margin: 0 0 1.5rem; padding: 0; }
  .assistente .prontas li { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: .6rem 0; border-bottom: 1px solid var(--linha); overflow-wrap: anywhere; }
  .assistente .navega { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .5rem; margin-top: 2rem; padding-top: 1.25rem; border-top: 1px solid var(--linha); }
  @media (max-width: 575px) {
    .assistente .passos a { font-size: 0; padding: .4rem 0 .6rem; } /* só as barras; o número do passo vem no texto */
    .assistente h1 { font-size: 1.5rem; }
  }
</style>
