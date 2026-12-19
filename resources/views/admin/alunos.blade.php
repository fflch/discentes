@extends('layout')

@section('title', 'Alunos que podem criar sites')

@section('styles')
@parent
@include('admin.estilos')
@endsection

@section('content')
@php $logarComo = Route::has('SenhaunicaLoginAs'); @endphp
@if ($logarComo)
  {{-- mesma rota do loginas da senhaunica-socialite; cada botão envia o codpes do aluno --}}
  <form id="logar-como" method="post" action="{{ route('SenhaunicaLoginAs') }}">@csrf</form>
@endif
<div class="admin">
  <h1>Alunos que podem criar sites</h1>
  <p class="explica">Alunos de pós-graduação e de iniciação científica com vínculo ativo, copiados do replicado todas as madrugadas (<code>alunos:sync</code>).
    Só eles, e os administradores, conseguem entrar no sistema.</p>

  <div class="resumo">
    <div><strong>{{ number_format($totais->sum(), 0, ',', '.') }}</strong><span>com vínculo ativo</span></div>
    <div><strong>{{ number_format($totais[App\Models\Aluno::POS] ?? 0, 0, ',', '.') }}</strong><span>de pós-graduação</span></div>
    <div><strong>{{ number_format($totais[App\Models\Aluno::IC] ?? 0, 0, ',', '.') }}</strong><span>de iniciação científica</span></div>
    <div><strong>{{ number_format($alunos->where('site_exists', true)->count(), 0, ',', '.') }}</strong><span>{{ $categoria || $soLattes || $extensao || $pagina ? 'desta lista' : '' }} já entraram e têm site</span></div>
    <div><strong>{{ number_format($alunos->where('pagina', 'publicada')->count(), 0, ',', '.') }}</strong><span>{{ $categoria || $soLattes || $extensao || $pagina ? 'desta lista' : '' }} com página publicada</span></div>
  </div>
  @php
    $porcento = fn ($parte, $todo) => $todo ? number_format(100 * $parte / $todo, 0, ',', '.').'%' : '0%';
  @endphp
  <p class="lattes-resumo">
    <i class="fas fa-id-card" aria-hidden="true"></i>
    <strong>Com currículo Lattes no replicado:</strong>
    {{ number_format($comLattes->sum(), 0, ',', '.') }} de {{ number_format($totais->sum(), 0, ',', '.') }} ({{ $porcento($comLattes->sum(), $totais->sum()) }})
    · pós-graduação {{ $porcento($comLattes[App\Models\Aluno::POS] ?? 0, $totais[App\Models\Aluno::POS] ?? 0) }}
    · iniciação científica {{ $porcento($comLattes[App\Models\Aluno::IC] ?? 0, $totais[App\Models\Aluno::IC] ?? 0) }}
  </p>
  <p class="lattes-resumo">
    <i class="fas fa-chalkboard-teacher" aria-hidden="true"></i>
    <strong>Cursos de cultura e extensão da FFLCH:</strong>
    {{ number_format((int) $comExtensao?->ministrou, 0, ',', '.') }} ministraram ({{ $porcento((int) $comExtensao?->ministrou, $totais->sum()) }})
    · {{ number_format((int) $comExtensao?->concluiu, 0, ',', '.') }} concluíram algum com aprovação ({{ $porcento((int) $comExtensao?->concluiu, $totais->sum()) }})
  </p>
  {{-- cada filtro muda só o que é dele e mantém os outros --}}
  @php $url = fn (array $mudar) => route('admin.alunos', array_filter(array_merge(['categoria' => $categoria, 'lattes' => $soLattes, 'extensao' => $extensao, 'pagina' => $pagina], $mudar))); @endphp

  <div class="ferramentas">
    <div class="btn-group filtro" role="group" aria-label="Categoria">
      <a class="btn btn-sm {{ ! $categoria ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ $url(['categoria' => null]) }}">Todos</a>
      @foreach (App\Models\Aluno::CATEGORIAS as $chave => $nome)
        <a class="btn btn-sm {{ $categoria === $chave ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ $url(['categoria' => $chave]) }}">{{ $nome }}</a>
      @endforeach
    </div>
    <div class="btn-group filtro" role="group" aria-label="Página">
      @foreach ([null => 'Com e sem página', 'com' => 'Com página', 'sem' => 'Sem página'] as $chave => $nome)
        <a class="btn btn-sm {{ $pagina === ($chave ?: null) ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ $url(['pagina' => $chave ?: null]) }}">{{ $nome }}</a>
      @endforeach
    </div>
    <a class="btn btn-sm {{ $soLattes ? 'btn-primary' : 'btn-outline-primary' }} filtro-lattes" href="{{ $url(['lattes' => ! $soLattes]) }}">
      <i class="fas {{ $soLattes ? 'fa-check-square' : 'fa-square' }}"></i> Só com Lattes</a>
    @foreach (App\Http\Controllers\AdminController::FILTROS_EXTENSAO as $chave => $nome)
      <a class="btn btn-sm {{ $extensao === $chave ? 'btn-primary' : 'btn-outline-primary' }} filtro-lattes" href="{{ $url(['extensao' => $extensao === $chave ? null : $chave]) }}">
        <i class="fas {{ $extensao === $chave ? 'fa-check-square' : 'fa-square' }}"></i> {{ $nome }}</a>
    @endforeach
    <input type="search" class="form-control" id="busca-admin" placeholder="Buscar por nome, número USP, e-mail, programa ou curso" aria-label="Buscar">
    <span class="text-muted"><span id="contador-admin">{{ $alunos->count() }}</span> alunos</span>
    <a class="btn btn-sm btn-outline-secondary ml-auto" href="{{ $url(['csv' => 1]) }}"><i class="fas fa-file-csv"></i> Baixar planilha</a>
  </div>

  @if ($alunos->isEmpty())
    <p class="alert alert-info">Nenhum aluno na base local. Rode <code>php artisan alunos:sync</code>.</p>
  @else
    <div class="table-responsive-md">
      <table class="table table-hover admin-lista">
        <thead><tr><th>Número USP</th><th>Nome</th><th>E-mail</th><th>Categoria</th><th>Nível / programa ou curso / projeto</th><th>Início do vínculo</th><th>Lattes</th><th>Extensão</th><th>Site</th><th>Página</th><th></th></tr></thead>
        <tbody>
          @foreach ($alunos as $aluno)
            <tr>
              <td class="numero" data-nome="Número USP">{{ $aluno->codpes }}</td>
              <td><strong>{{ $aluno->nome }}</strong>@if ($aluno->bloqueado_em) <span class="badge badge-danger">Bloqueado</span> @endif</td>
              <td data-nome="E-mail">{{ $aluno->email }}</td>
              <td data-nome="Categoria"><span class="categoria categoria-{{ $aluno->categoria }}">{{ $aluno->categoriaNome() }}</span></td>
              <td data-nome="Nível / programa">
                @if ($aluno->nivel) {{ App\Models\Aluno::NIVEIS[$aluno->nivel] ?? $aluno->nivel }}<br> @endif
                @if ($aluno->curso)
                  {{ $aluno->curso }}@if ($aluno->habilitacao)<small class="d-block">{{ $aluno->habilitacao }}</small>@endif
                @endif
                <small class="d-block text-muted">@if ($aluno->curso)Projeto: @endif{{ $aluno->programa }}</small>
              </td>
              <td class="numero" data-nome="Início do vínculo" data-ordem="{{ $aluno->inicio_vinculo?->format('Ymd') }}">{{ $aluno->inicio_vinculo?->format('d/m/Y') }}</td>
              <td data-nome="Lattes">
                @if ($aluno->id_lattes)
                  <a class="text-nowrap" href="http://lattes.cnpq.br/{{ $aluno->id_lattes }}" target="_blank" rel="noopener"><i class="fas fa-check text-success"></i> Lattes</a>
                  @if ($aluno->lattes_atualizado_em) <small class="d-block text-muted text-nowrap">atualizado em {{ $aluno->lattes_atualizado_em->format('d/m/Y') }}</small> @endif
                @else
                  <span class="text-muted">Não</span>
                @endif
              </td>
              <td data-nome="Extensão" data-ordem="{{ sprintf('%05d%05d', $aluno->extensao->total_ministrados ?? 0, $aluno->extensao->total_concluidos ?? 0) }}">
                @if ($aluno->extensao?->total_ministrados)
                  <span class="text-nowrap"><i class="fas fa-chalkboard-teacher text-success"></i> Ministrou {{ $aluno->extensao->total_ministrados }}</span>
                @endif
                @if ($aluno->extensao?->total_concluidos)
                  <small class="d-block text-muted text-nowrap">concluiu {{ $aluno->extensao->total_concluidos }}</small>
                @endif
                @unless ($aluno->extensao)
                  <span class="text-muted">Não</span>
                @endunless
              </td>
              <td data-nome="Site">
                @if ($aluno->site_exists)
                  <span class="text-success"><i class="fas fa-check"></i> Sim</span>
                @else
                  <span class="text-muted">Não</span>
                @endif
              </td>
              <td data-nome="Página" data-ordem="{{ $aluno->pagina === 'publicada' ? 2 : ($aluno->pagina ? 1 : 0) }}">
                @if ($aluno->pagina === 'publicada')
                  <span class="text-success text-nowrap"><i class="fas fa-check"></i> Publicada</span>
                  @if ($aluno->pagina_url)
                    <a class="d-block small text-nowrap" href="{{ $aluno->pagina_url }}" target="_blank" rel="noopener">Ver página</a>
                  @endif
                @elseif ($aluno->pagina)
                  <span class="text-muted">Não</span>
                  <small class="d-block text-muted">{{ $aluno->pagina }}</small>
                @else
                  <span class="text-muted">Não</span>
                @endif
              </td>
              <td>
                <div class="d-flex flex-column" style="gap: .3rem">
                  @if ($aluno->bloqueado_em)
                    <form method="post" action="{{ route('admin.alunos.desbloquear', $aluno) }}">@csrf <button class="btn btn-sm btn-outline-success text-nowrap w-100">Desbloquear</button></form>
                  @else
                    {{-- bloqueado não entra: logar como ele mostraria uma tela que ele mesmo não vê --}}
                    @if ($logarComo)
                      <button class="btn btn-sm btn-outline-primary text-nowrap" form="logar-como" name="codpes" value="{{ $aluno->codpes }}" aria-label="Logar como {{ $aluno->nome }}">Logar como</button>
                    @endif
                    <a class="btn btn-sm btn-outline-danger text-nowrap" href="{{ route('admin.alunos.bloquear', $aluno) }}">Bloquear</a>
                  @endif
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection

@section('javascripts_bottom')
@parent
@include('admin.busca')
@endsection
