@extends('layout')

@section('title', 'Apagar o site de '.$site->nome)

@section('styles')
@parent
@include('admin.estilos')
@endsection

@section('content')
@php $aluno = $site->aluno; @endphp
<div class="admin" style="max-width: 46rem">
  <h1>Apagar o site de {{ $site->nome }}</h1>

  <div class="card mb-3">
    <div class="card-body">
      <p class="mb-1"><strong>{{ $site->nome }}</strong> · número USP {{ $site->codpes }}@if ($aluno?->email) · {{ $aluno->email }}@endif</p>
      @if (! $aluno)
        <p class="mb-0 text-muted">Aluno fora do cadastro do portal.</p>
      @elseif ($aluno->vinculo_perdido_em)
        <p class="mb-0 text-danger"><i class="fas fa-times-circle"></i> <strong>Perdeu o vínculo</strong> de {{ mb_strtolower($aluno->categoriaNome()) }}
          em {{ $aluno->vinculo_perdido_em->format('d/m/Y') }}. Não entra mais no portal.</p>
      @else
        <p class="mb-0 text-success"><i class="fas fa-check-circle"></i> <strong>Ainda tem vínculo</strong>: {{ $aluno->vinculo() }}@if ($aluno->inicio_vinculo), desde {{ $aluno->inicio_vinculo->format('d/m/Y') }}@endif.</p>
      @endif
      @if ($aluno?->bloqueado_em)
        <p class="mb-0 mt-1 text-danger font-weight-bold">Aluno bloqueado desde {{ $aluno->bloqueado_em->format('d/m/Y') }}.</p>
      @endif
    </div>
  </div>

  <p>Será apagado <strong>de vez</strong>, sem como recuperar:</p>
  <ul>
    <li>{{ $site->todasAsPaginas->count() }} {{ $site->todasAsPaginas->count() === 1 ? 'página' : 'páginas' }}@if ($site->todasAsPaginas->isNotEmpty()) ({{ $site->todasAsPaginas->pluck('titulo')->join(', ', ' e ') }})@endif{{ $site->todasAsPaginas->where('idioma', '!=', 'pt')->isNotEmpty() ? ', em todos os idiomas' : '' }}, com o histórico de versões e o menu;</li>
    <li>{{ $site->imagens_count }} {{ $site->imagens_count === 1 ? 'imagem' : 'imagens' }} (foto incluída) e {{ $site->arquivos_count }} {{ $site->arquivos_count === 1 ? 'arquivo' : 'arquivos' }}, {{ App\Support\Cota::formatar($usado) }} no total;</li>
    <li>@if ($site->enderecos->isNotEmpty()) o endereço {{ $site->enderecos->map(fn ($e) => '/'.$e->slug)->join(', ') }}, que fica livre para outra pessoa; @else as configurações do site; @endif</li>
  </ul>
  <p class="text-muted">O cadastro do aluno e o Lattes continuam.
    @if ($aluno && ! $aluno->vinculo_perdido_em && ! $aluno->bloqueado_em)
      Como ainda tem vínculo, se entrar de novo o aluno começa um site novo, vazio. Para impedir isso, bloqueie o aluno.
    @endif
    Para só tirar o site do ar, guardando o conteúdo, use <a href="{{ route('admin.sites.desativar', $site) }}">Desativar site</a>.</p>

  <form method="post" action="{{ route('admin.sites.destroy', $site) }}">
    @csrf
    @method('DELETE')
    <div class="form-group">
      <label for="confirmacao">Para confirmar, digite o número USP do aluno: <strong>{{ $site->codpes }}</strong></label>
      <input class="form-control @error('confirmacao') is-invalid @enderror" id="confirmacao" name="confirmacao" inputmode="numeric" autocomplete="off" required style="max-width: 14rem">
      @error('confirmacao') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <button class="btn btn-danger"><i class="fas fa-trash-alt"></i> Apagar tudo</button>
    <a class="btn btn-link" href="{{ route('admin.sites') }}">Cancelar</a>
  </form>
</div>
@endsection
