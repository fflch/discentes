@extends('layout')

{{-- só aqui a paleta do aluno vale; um $site de um @foreach em outra tela não pode pintar o portal --}}
@php $paletaSite = $site; @endphp

{{-- Páginas do site do aluno: o texto principal (@section('miolo')) e as páginas postas nos blocos laterais --}}
@section('styles')
@parent
@include('site.estilos')
<style>
  /* o endereço do site, na faixa do login (login_bar do tema) */
  .endereco-site { display: flex; align-items: center; gap: .2rem; min-width: 0; font-size: .8rem; color: var(--fflch-muted, #5d6a85); }
  .endereco-site a { color: inherit; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .endereco-site a:hover, .endereco-site a:focus { color: var(--fflch-blue, #062b6f); }
  .endereco-site button { padding: .2rem .4rem; border: 0; border-radius: .4rem; background: none; color: #9aa5bb; line-height: 1; }
  .endereco-site button:hover, .endereco-site button:focus { color: var(--fflch-blue, #062b6f); }
  #skin_login_bar .endereco-site svg { color: inherit; } /* o tema pinta de azul os ícones da faixa */
  @media (max-width: 575px) {
    #skin_login_bar .fflch-login-bar { flex-wrap: wrap; gap: .25rem .75rem; }
    #skin_login_bar .fflch-login-bar-start { flex: 1 0 100%; } /* não cabem lado a lado */
  }
  /* bandeiras dos idiomas do site, ao lado do endereço; a do idioma aberto fica marcada */
  #skin_login_bar .fflch-login-bar-start { display: flex; flex-wrap: wrap; align-items: center; gap: .25rem 1rem; }
  .idiomas-site { display: flex; gap: .35rem; }
  .idiomas-site a { display: block; padding: 2px; border: 2px solid transparent; border-radius: .3rem; line-height: 0; opacity: .6; }
  .idiomas-site a:hover, .idiomas-site a:focus { opacity: 1; }
  .idiomas-site a[aria-current] { border-color: var(--fflch-blue, #062b6f); opacity: 1; }
  .idiomas-site .bandeira { display: block; border-radius: 2px; box-shadow: 0 0 0 1px rgba(0,0,0,.12); }
  /* foto da pessoa na página inicial (o Lattes tem a dele, no cabeçalho) */
  .retrato-inicial { float: right; width: 7.5rem; height: 7.5rem; margin: 0 0 1rem 1.5rem; border-radius: 50%; object-fit: cover; background: var(--fflch-blue-50, #eef2fa); }
  @media (max-width: 575px) { .retrato-inicial { width: 5.5rem; height: 5.5rem; margin-left: 1rem; } }
  .com-laterais { display: grid; gap: 2rem; }
  .com-laterais > * { min-width: 0; }
  .com-laterais .bloco { padding: 1.25rem; margin-bottom: 1.25rem; border-radius: .8rem; background: var(--fflch-blue-50, #eef2fa); }
  .com-laterais .bloco h2 { font-size: 1.15rem; font-weight: 700; color: var(--fflch-blue, #062b6f); margin: 0 0 .75rem; }
  .com-laterais .bloco .conteudo-site > :last-child { margin-bottom: 0; }
  .com-laterais .bloco-pronto ul { list-style: none; margin: 0 0 .75rem; padding: 0; }
  .com-laterais .bloco-pronto li { padding: .3rem 0; border-bottom: 1px solid var(--fflch-line, #e4e2dd); font-size: .95rem; overflow-wrap: anywhere; }
  .com-laterais .bloco-pronto li:last-child { border-bottom: 0; }
  .com-laterais .bloco-pronto .numero { font-weight: 700; color: var(--fflch-blue, #062b6f); }
  .com-laterais .bloco-pronto .ver-tudo { font-weight: 600; text-decoration: underline; }
  .com-laterais .lattes .row > * { flex: 0 0 100%; max-width: 100%; } /* o miolo fica estreito para duas colunas */
  @media (min-width: 992px) {
    .com-laterais { align-items: start; }
    .com-laterais.esquerda { grid-template-columns: 16rem minmax(0, 1fr); }
    .com-laterais.direita { grid-template-columns: minmax(0, 1fr) 16rem; }
    .com-laterais.esquerda.direita { grid-template-columns: 14rem minmax(0, 1fr) 14rem; }
    .com-laterais > * { grid-row: 1; }
    .com-laterais.esquerda > main { grid-column: 2; }
    .com-laterais > .lateral-esquerda { grid-column: 1; }
  }
</style>
@endsection

@section('content')
{{-- no celular os blocos ficam abaixo do texto --}}
<div class="{{ $laterais->isNotEmpty() ? 'com-laterais '.$laterais->keys()->implode(' ') : '' }}" @if (in_array($idioma ?? 'pt', App\Support\Idiomas::DIREITA_PARA_ESQUERDA, true)) dir="rtl" @endif>
  <main>
    @if ($retrato ?? null)
      <img class="retrato-inicial" src="{{ route('imagens.show', $retrato, false) }}" alt="Foto de {{ $site->nome }}" width="120" height="120">
    @endif
    @yield('miolo')
  </main>
  @foreach ($laterais as $lado => $blocos)
    <aside class="lateral-{{ $lado }}" aria-label="Bloco lateral {{ $lado === 'esquerda' ? 'esquerdo' : 'direito' }}">
      @foreach ($blocos as $item)
        @if ($bloco = $item['pagina'] ?? null)
          <section class="bloco">
            <h2>{{ $bloco->titulo }}</h2>
            {{-- HTML já limpo ao salvar (App\Support\Html) --}}
            <div class="conteudo-site">{!! $bloco->conteudo !!}</div>
            @if ($dono)
              <p class="mt-3 mb-0"><a class="btn btn-sm btn-outline-primary" href="{{ route('paginas.edit', $bloco) }}" aria-label="Editar {{ $bloco->titulo }}">Editar</a></p>
            @endif
          </section>
        @else
          @include('site.bloco-pronto', ['bloco' => $item, 'aluno' => $alunoBlocos])
        @endif
      @endforeach
    </aside>
  @endforeach
</div>
@endsection

@section('javascripts_bottom')
@parent
<script>
  @if (($idioma ?? 'pt') !== 'pt')
    document.documentElement.lang = @json($idioma); {{-- o tema escreve lang="pt-BR" --}}
  @endif
  document.getElementById('copiar-endereco').addEventListener('click', async function () {
    const aviso = document.getElementById('endereco-copiado');
    try {
      await navigator.clipboard.writeText(this.dataset.link);
      aviso.textContent = 'Copiado';
      setTimeout(() => aviso.textContent = '', 2000);
    } catch {
      prompt('Copie o endereço:', this.dataset.link); // sem https o navegador não deixa copiar direto
    }
  });
</script>
@endsection
