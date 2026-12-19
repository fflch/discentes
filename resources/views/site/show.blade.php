@extends('site.layout')

@section('title', ($pagina ? $pagina->titulo.' - ' : '').$site->nome)

@section('miolo')
@if ($dono)
  <div class="d-flex flex-wrap justify-content-end mb-2" style="gap: .5rem">
    @if ($pagina)
      <button type="button" class="btn btn-sm btn-outline-primary" id="editar">Editar esta página</button>
    @endif
    <a class="btn btn-sm btn-outline-primary" href="{{ route('paginas.create', $idioma === 'pt' ? [] : ['idioma' => $idioma]) }}">Nova página{{ $idioma === 'pt' ? '' : ' em '.App\Support\Idiomas::TODOS[$idioma]['pt'] }}</a>
  </div>
@endif

<div id="leitura">
  <h1 class="h3">{{ $pagina->titulo ?? $site->nome }}</h1>
  @if (! $pagina && $aluno)
    {{-- sem página inicial escolhida, o site abre com os dados da pessoa (só em português: o vínculo vem assim da USP) --}}
    @include('site.vinculo')
  @endif
  {{-- HTML já limpo ao salvar (App\Support\Html) --}}
  <div class="conteudo-site">{!! $pagina?->conteudo !!}</div>
</div>

@if ($dono && $pagina)
  <form id="edicao" method="post" action="{{ route('paginas.conteudo', $pagina) }}" style="display: none; clear: both">
    @csrf @method('put')
    <div class="form-group">
      <label for="titulo">Título</label>
      <input type="text" class="form-control" id="titulo" name="titulo" value="{{ old('titulo', $pagina->titulo) }}" maxlength="150" required>
    </div>
    @include('configuracoes.editor', ['conteudo' => $pagina->conteudo])
    <button class="btn btn-primary">Salvar</button>
    <button type="button" class="btn btn-link" id="cancelar">Cancelar</button>
  </form>
@endif
@endsection

@if ($dono && $pagina)
  @section('javascripts_bottom')
  @parent
  <script>
    $('#editar').on('click', () => { $('#leitura, #editar').hide(); $('#edicao').show(); });
    $('#cancelar').on('click', () => location.reload());
    @if ($errors->any()) $('#editar').click(); @endif
  </script>
  @endsection
@endif
