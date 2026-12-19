@extends('layout')

{{-- Páginas que os alunos criaram em outros idiomas, agrupadas por idioma (AdminController::idiomas). Igual à tela dos docentes. --}}
@section('title', 'Páginas criadas em outros idiomas')

@section('styles')
@parent
@include('admin.estilos')
<style>
  .admin .idioma { display: flex; align-items: center; gap: .4rem; margin-top: .35rem; font-size: .8rem; font-weight: 600; color: var(--suave); text-transform: uppercase; letter-spacing: .04em; }
  .admin .idioma:first-child { margin-top: 0; }
</style>
@endsection

@section('content')
@php $logarComo = Route::has('SenhaunicaLoginAs'); @endphp
<div class="admin">
  <h1>Páginas criadas em outros idiomas</h1>
  <p class="mb-3">
    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.sites') }}">Todos os sites</a>
    <a class="btn btn-sm btn-primary" href="{{ route('admin.idiomas') }}"><i class="fas fa-language"></i> Em outros idiomas</a>
  </p>
  @if ($sites->isEmpty())
    <p class="alert alert-info">Nenhum aluno criou páginas em outros idiomas ainda.</p>
  @else
    <p class="explica">{{ $sites->count() }} {{ $sites->count() === 1 ? 'aluno criou' : 'alunos criaram' }} ao menos uma página em outro idioma.
      Quem mexeu por último vem primeiro. Desativar ou apagar vale para o site inteiro, em todos os idiomas.</p>
    @if ($logarComo)
      <form id="logar-como" method="post" action="{{ route('SenhaunicaLoginAs') }}">@csrf</form>
    @endif
    <div class="ferramentas">
      <input type="search" class="form-control" id="busca-admin" placeholder="Buscar por nome, número USP ou página" aria-label="Buscar">
      <span class="text-muted"><span id="contador-admin">{{ $sites->count() }}</span> sites</span>
    </div>
    <table class="table admin-lista">
      <thead><tr><th>Aluno</th><th>Número USP</th><th>Categoria</th><th>Páginas</th><th>Última alteração</th><th></th></tr></thead>
      <tbody>
        @foreach ($sites as $site)
          @php $slug = $site->enderecoPublico()?->slug; @endphp
          <tr>
            <td>@include('admin.linha-site')</td>
            <td class="numero" data-nome="Número USP">{{ $site->codpes }}</td>
            <td data-nome="Categoria">
              <span class="categoria categoria-{{ $site->aluno->categoria }}">{{ $site->aluno->categoriaNome() }}</span>
              @include('admin.situacao-vinculo', ['aluno' => $site->aluno])
              @if ($site->aluno->bloqueado_em)
                <small class="d-block text-danger font-weight-bold">Aluno bloqueado</small>
              @endif
              @if ($site->desativado_em)
                <small class="d-block text-danger font-weight-bold">Site desativado pelo admin</small>
              @endif
            </td>
            <td data-nome="Páginas">
              <ul class="paginas">
                @foreach ($site->todasAsPaginas->groupBy('idioma') as $codigo => $paginas)
                  @php $ligado = in_array($codigo, $site->idiomasAtivos(), true); @endphp
                  <li class="idioma">@include('partials.bandeira', ['codigo' => $codigo]) {{ App\Support\Idiomas::TODOS[$codigo]['pt'] ?? $codigo }}
                    @unless ($ligado) <small class="text-lowercase">(desligado)</small> @endunless</li>
                  @foreach ($paginas as $pagina)
                    <li>
                      @if ($slug && $ligado)
                        <a href="{{ route('site.idioma', [$slug, $codigo, $pagina->slug]) }}">{{ $pagina->titulo }}</a>
                      @else
                        {{ $pagina->titulo }}
                      @endif
                    </li>
                  @endforeach
                @endforeach
              </ul>
            </td>
            <td class="numero" data-nome="Última alteração">{{ \Illuminate\Support\Carbon::parse($site->alterado_em)->format('d/m/Y H:i') }}</td>
            <td>
              <div class="d-flex flex-column" style="gap: .3rem">
                @if ($logarComo && ! $site->aluno->vinculo_perdido_em && ! $site->aluno->bloqueado_em)
                  <button class="btn btn-sm btn-outline-primary text-nowrap" form="logar-como" name="codpes" value="{{ $site->codpes }}" aria-label="Logar como {{ $site->nome }}">Logar como</button>
                @endif
                @if ($site->desativado_em)
                  <form method="post" action="{{ route('admin.sites.reativar', $site) }}">@csrf <button class="btn btn-sm btn-outline-success text-nowrap w-100">Reativar site</button></form>
                @else
                  <a class="btn btn-sm btn-outline-danger text-nowrap" href="{{ route('admin.sites.desativar', $site) }}">Desativar site</a>
                @endif
                <a class="btn btn-sm btn-danger text-nowrap" href="{{ route('admin.sites.apagar', $site) }}"><i class="fas fa-trash-alt"></i> Apagar site</a>
              </div>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>
@endsection

@section('javascripts_bottom')
@parent
@include('admin.busca')
@endsection
