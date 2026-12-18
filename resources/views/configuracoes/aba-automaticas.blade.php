{{-- Aba "Páginas automáticas": as que o sistema monta com os dados da USP e do Lattes. Aqui só se vê onde estão e o endereço. --}}
@php
  $inicial = $site->inicial($prontas);
  $noMenu = $menuItens->pluck('tipo')->all();
  $slugSite = $site->endereco?->slug;
  $proprias = $paginas->pluck('slug')->all();
@endphp
@include('configuracoes.ajuda', ['texto' => 'Páginas que o sistema monta sozinho, com os seus dados. Você não precisa escrever nem atualizar nada.', 'dicas' => [
    'O <strong>Lattes</strong> vem do CNPq, pelos sistemas da USP, e é atualizado todas as madrugadas: mudou o currículo, no dia seguinte a página acompanha.',
    'Achou algo errado? A correção é no seu Lattes, na plataforma do CNPq.',
    'Começou agora na pós ou na IC? O Lattes aparece um ou dois dias depois de o seu vínculo entrar nos sistemas da USP.',
    'O endereço de cada uma funciona mesmo fora do menu, e pode ser divulgado. Para pô-las no menu, num bloco ou como página inicial, use as abas "Menu", "Blocos laterais" e "Geral".',
    '"Ainda sem dados" quer dizer que os sistemas da USP ainda não têm o seu Lattes; a página aparece sozinha quando houver.',
]])
<table class="table tabela-config">
  <thead><tr><th scope="col">Página</th><th scope="col">Endereço</th><th scope="col">Onde aparece</th></tr></thead>
  <tbody>
    @foreach (App\Support\PaginasProntas::TODAS as $tipo => $p)
      @php $endereco = $slugSite ? route('site', [$slugSite, $p['slug']]) : null; @endphp
      <tr>
        <td><strong>{{ $p['titulo'] }}</strong><small class="d-block text-muted">{{ $p['descricao'] }}</small></td>
        @if (isset($prontas[$tipo]))
          <td data-rotulo="Endereço">
            @if ($endereco)
              <span class="endereco-copiavel">
                <a href="{{ $endereco }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://#', '', $endereco) }}</a>
                <button type="button" data-copiar="{{ $endereco }}" title="Copiar endereço" aria-label="Copiar o endereço de {{ $p['titulo'] }}"><i class="far fa-copy"></i></button>
              </span>
            @endif
          </td>
          <td data-rotulo="Onde aparece" class="lugares">
            @if ($inicial === $tipo) <span class="badge badge-lugar">Página inicial</span> @endif
            @if (in_array($tipo, $noMenu, true)) <span class="badge badge-lugar">Menu</span> @endif
            @unless ($inicial === $tipo || in_array($tipo, $noMenu, true))
              <span class="text-muted small">Fora do menu: abre só pelo endereço</span>
            @endunless
          </td>
        @else
          <td colspan="2" class="text-muted small">
            {{ in_array($p['slug'], $proprias, true) ? 'Você tem uma página própria neste endereço, e ela continua valendo.' : 'Ainda sem dados para você.' }}
          </td>
        @endif
      </tr>
    @endforeach
  </tbody>
</table>
