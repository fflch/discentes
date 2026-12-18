@extends('layout')

@section('title', 'Versões')

@section('content')
<h1 class="h3">Versões de {{ $pagina->titulo }}</h1>
<p><a href="{{ route('configuracoes') }}">Voltar para as configurações</a></p>
<div class="table-responsive">
<table class="table">
  <thead><tr><th>Gravada em</th><th>Título</th><th></th></tr></thead>
  <tbody>
    @foreach ($versoes as $versao)
      <tr>
        <td>{{ $versao->created_at->format('d/m/Y H:i:s') }}</td>
        <td>{{ $versao->titulo }}</td>
        <td class="text-right">
          <a class="btn btn-sm btn-outline-primary" href="{{ route('versoes.show', [$pagina, $versao]) }}">Ver</a>
          @if ($versoes->onFirstPage() && $loop->first)
            <span class="text-muted">Versão atual</span>
          @else
            <form class="d-inline" method="post" action="{{ route('versoes.reverter', [$pagina, $versao]) }}">
              @csrf
              <button class="btn btn-sm btn-outline-primary">Reverter para esta</button>
            </form>
          @endif
        </td>
      </tr>
    @endforeach
  </tbody>
</table>
</div>
{{ $versoes->links() }}
@endsection
