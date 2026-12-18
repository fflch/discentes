@extends('layout')

@section('title', $titulo)

@section('styles')
@parent
@include('admin.estilos')
@endsection

@section('content')
<div class="admin" style="max-width: 46rem">
  <h1>{{ $titulo }}</h1>
  <p class="explica">{{ $explica }}</p>
  <form method="post" action="{{ $acao }}">
    @csrf
    <div class="form-group">
      <label for="motivo"><strong>Motivo</strong></label>
      <textarea class="form-control @error('motivo') is-invalid @enderror" id="motivo" name="motivo" rows="5" required minlength="10" maxlength="2000"
        placeholder="Ex.: publicação de conteúdo sem relação com a universidade ou com a pesquisa acadêmica.">{{ old('motivo') }}</textarea>
      @error('motivo') <div class="invalid-feedback">{{ $message }}</div> @enderror
      <small class="form-text text-muted">
        @if ($email)
          Vai no e-mail enviado ao aluno, em {{ $email }}.
        @else
          Este aluno não tem e-mail cadastrado: ele não será avisado.
        @endif
      </small>
    </div>
    <button class="btn btn-danger">{{ $botao }}</button>
    <a class="btn btn-link" href="{{ url()->previous() }}">Cancelar</a>
  </form>
</div>
@endsection
