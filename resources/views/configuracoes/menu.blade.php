{{-- Passo "Menu" do passo a passo: itens do menu (a página inicial e os blocos têm passos próprios). Recebe $passo: para onde ir depois de salvar. --}}
@if ($paginas->isNotEmpty() || $prontas || $menuItens->isNotEmpty())
  <form method="post" action="{{ route('configuracoes.menu') }}">
    @csrf @method('put')
    @isset ($passo) <input type="hidden" name="passo" value="{{ $passo }}"> @endisset
    @if (($idioma ?? 'pt') !== 'pt') <input type="hidden" name="idioma" value="{{ $idioma }}"> @endif
    @include('configuracoes.menu-itens')
    <button class="btn btn-primary">{{ isset($passo) ? 'Salvar e continuar' : 'Salvar' }}</button>
  </form>
@endif
