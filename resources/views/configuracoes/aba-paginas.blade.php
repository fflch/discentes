{{-- Aba "Minhas páginas": as páginas que a pessoa escreveu, com endereço completo e onde aparecem --}}
@php
  $inicial = $site->inicial($prontas);
  $noMenu = $menuItens->where('tipo', App\Models\MenuItem::PAGINA)->pluck('pagina_id')->all();
  $slugSite = $site->endereco?->slug;
@endphp
@include('configuracoes.ajuda', ['texto' => 'As páginas que você escreve: apresentação, pesquisa, contato, o que quiser.', 'dicas' => [
    'Cada página tem endereço próprio, que funciona mesmo fora do menu e dos blocos. Para tirar uma página do ar, apague-a.',
    '<strong>Onde aparece</strong> mostra se ela está no menu, num bloco lateral ou é a página inicial. Para mudar, use as abas "Menu", "Blocos laterais" e "Geral".',
    'Também dá para editar direto no site: com você logado, cada página sua tem o botão "Editar esta página".',
    '<strong>Versões</strong>: cada vez que você salva, uma cópia fica guardada. Dá para ver e voltar a qualquer uma.',
    'No editor, o botão "HTML" mostra o código da página, para quem quiser ajustar à mão.',
]])
<p class="mb-3">
  <a class="btn btn-primary" href="{{ route('paginas.create') }}"><i class="fas fa-plus"></i> Nova página</a>
</p>
@if ($paginas->isEmpty())
  <p>Você ainda não criou nenhuma página.</p>
@else
  <table class="table tabela-config">
    <thead><tr><th scope="col">Página</th><th scope="col">Endereço</th><th scope="col">Onde aparece</th><th scope="col">Criada em</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
    <tbody>
      @foreach ($paginas->sortBy('titulo', SORT_NATURAL | SORT_FLAG_CASE) as $pagina)
        @php $endereco = $slugSite ? route('site', [$slugSite, $pagina->slug]) : null; @endphp
        <tr>
          <td><strong>{{ $pagina->titulo }}</strong></td>
          <td data-rotulo="Endereço">
            @if ($endereco)
              <span class="endereco-copiavel">
                <a href="{{ $endereco }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://#', '', $endereco) }}</a>
                <button type="button" data-copiar="{{ $endereco }}" title="Copiar endereço" aria-label="Copiar o endereço de {{ $pagina->titulo }}"><i class="far fa-copy"></i></button>
              </span>
            @endif
          </td>
          <td data-rotulo="Onde aparece" class="lugares">
            @if ($inicial === 'pagina:'.$pagina->id) <span class="badge badge-lugar">Página inicial</span> @endif
            @if (in_array($pagina->id, $noMenu, true)) <span class="badge badge-lugar">Menu</span> @endif
            @if ($pagina->lateral) <span class="badge badge-lugar">Bloco {{ $pagina->lateral === 'esquerda' ? 'esquerdo' : 'direito' }}</span> @endif
            @unless ($inicial === 'pagina:'.$pagina->id || in_array($pagina->id, $noMenu, true) || $pagina->lateral)
              <span class="text-muted small">Só pelo endereço</span>
            @endunless
          </td>
          <td data-rotulo="Criada em" class="text-nowrap">{{ $pagina->created_at?->format('d/m/Y') }}</td>
          <td class="text-right text-nowrap">
            <a class="btn btn-sm btn-outline-primary" href="{{ route('paginas.edit', $pagina) }}" aria-label="Editar {{ $pagina->titulo }}">Editar</a>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('versoes.index', $pagina) }}" aria-label="Versões de {{ $pagina->titulo }}">Versões</a>
            <form class="d-inline" method="post" action="{{ route('paginas.destroy', $pagina) }}"
              onsubmit="return confirm('Apagar esta página e todas as versões dela? Não dá para desfazer.')">
              @csrf @method('delete')
              <input type="hidden" name="aba" value="paginas">
              <button class="btn btn-sm btn-outline-danger" aria-label="Apagar {{ $pagina->titulo }}">Apagar</button>
            </form>
          </td>
        </tr>
      @endforeach
    </tbody>
  </table>
@endif
