{{-- Aba "Páginas automáticas": as que o sistema monta com os dados da USP e do Lattes. Mostra onde estão e o endereço, e deixa escolher o que cada uma mostra. --}}
@php
  $inicial = $site->inicial($prontas);
  $noMenu = $menuItens->pluck('tipo')->all();
  $slugSite = $site->endereco?->slug;
  $proprias = $paginas->pluck('slug')->all();
@endphp
@include('configuracoes.ajuda', ['texto' => 'Páginas que o sistema monta sozinho, com os seus dados. Você não precisa escrever nem atualizar nada.', 'dicas' => [
    'O <strong>Lattes</strong> vem do CNPq, pelos sistemas da USP, e é atualizado todas as madrugadas: mudou o currículo, no dia seguinte a página acompanha.',
    '<strong>Cursos de extensão</strong> vem do sistema de cultura e extensão da USP (Apolo): os cursos da FFLCH que você ministrou e os que fez e concluiu com aprovação. Também é atualizada todas as madrugadas.',
    'Achou algo errado? A correção é na origem: no seu Lattes, na plataforma do CNPq, ou com a seção de cultura e extensão.',
    'Começou agora na pós ou na IC? As páginas aparecem um ou dois dias depois de o seu vínculo entrar nos sistemas da USP.',
    'O endereço de cada uma funciona mesmo fora do menu, e pode ser divulgado. Para pô-las no menu, num bloco ou como página inicial, use as abas "Menu", "Blocos laterais" e "Geral".',
    'Na coluna <strong>Conteúdo</strong>, o botão <i class="fas fa-cog"></i> Escolher abre os blocos da página: desmarque o que não quer (os projetos do Lattes, os cursos que concluiu...), mude a ordem e escolha o que vem fechado, só com o título, para a página ficar mais curta. Sem mudança, a página mostra tudo, aberto.',
    '"Ainda sem dados" quer dizer que os sistemas da USP não têm nada seu desse tipo; a página aparece sozinha quando houver.',
]])
<table class="table tabela-config">
  <thead><tr><th scope="col">Página</th><th scope="col">Endereço</th><th scope="col">Onde aparece</th><th scope="col">Conteúdo</th></tr></thead>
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
          <td data-rotulo="Conteúdo" class="text-nowrap">
            <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#conteudo-{{ $tipo }}"
              aria-label="Escolher o que a página {{ $p['titulo'] }} mostra"><i class="fas fa-cog"></i> Escolher</button>
            <small class="d-block text-muted mt-1">{{ App\Support\PaginasProntas::resumo($tipo, $site->secoes_prontas) }}</small>
          </td>
        @else
          <td colspan="3" class="text-muted small">
            {{ in_array($p['slug'], $proprias, true) ? 'Você tem uma página própria neste endereço, e ela continua valendo.' : 'Ainda sem dados para você.' }}
          </td>
        @endif
      </tr>
    @endforeach
  </tbody>
</table>

{{-- uma janela por página, aberta pela engrenagem da coluna "Conteúdo"; cada uma salva só a própria página --}}
@foreach ($prontas as $tipo => $p)
  <div class="modal fade" id="conteudo-{{ $tipo }}" tabindex="-1" role="dialog" aria-labelledby="conteudo-{{ $tipo }}-titulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-lg" role="document">
      <form class="modal-content" method="post" action="{{ route('configuracoes.secoes') }}">
        @csrf @method('put')
        <input type="hidden" name="aba" value="automaticas">
        <div class="modal-header">
          <h2 class="modal-title h5" id="conteudo-{{ $tipo }}-titulo">O que a página {{ $p['titulo'] }} mostra</h2>
          <button type="button" class="close" data-dismiss="modal" aria-label="Fechar"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <p class="text-muted small">Desmarque o que não quer mostrar. Arraste pela alça <i class="fas fa-grip-vertical"></i>, ou use as setas, para mudar a ordem.
            Em <strong>Fechado</strong>, o bloco aparece só com o título, e o visitante clica para abrir. Um bloco sem dados para você não aparece, mesmo marcado.</p>
          @include('configuracoes.secoes-lista')
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-link" data-dismiss="modal">Cancelar</button>
          <button class="btn btn-primary">Salvar</button>
        </div>
      </form>
    </div>
  </div>
@endforeach

@section('javascripts_bottom')
@parent
<script>
  // a janela fora das abas: dentro delas o fundo escuro pode ficar por cima
  $('.modal[id^="conteudo-"]').appendTo('body');
</script>
@endsection
