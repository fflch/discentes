@extends('laravel-usp-theme::master')

@section('styles')
@include('partials.paleta')
<style>
  .vinculo-atual { display: inline-flex; align-items: center; gap: .5rem; margin-right: auto; padding: .4rem .9rem; border-radius: 2rem; background: var(--fflch-blue-50, #eef2fa); color: var(--fflch-blue, #062b6f); font-size: .9rem; }
  .vinculo-atual strong { font-weight: 600; }
</style>
@endsection

@section('flash')
@auth
  @can('configurar-site')
    {{-- em todas as telas: o vínculo atual e o passo a passo, que pode ser refeito a qualquer momento --}}
    @php $alunoLogado = auth()->user()->aluno(); @endphp
    <div class="d-flex flex-wrap align-items-center justify-content-end mb-3" style="gap: .5rem">
      @if ($alunoLogado)
        <span class="vinculo-atual" title="Vínculo atual na USP">
          <i class="fas {{ $alunoLogado->categoria === App\Models\Aluno::POS ? 'fa-graduation-cap' : 'fa-flask' }}" aria-hidden="true"></i>
          <span>Seu vínculo: <strong>{{ $alunoLogado->vinculo() }}</strong>
            @if ($alunoLogado->inicio_vinculo) <span class="text-muted">· desde {{ $alunoLogado->inicio_vinculo->format('d/m/Y') }}</span> @endif
          </span>
        </span>
      @elsecan('admin')
        <span class="vinculo-atual"><i class="fas fa-user-shield" aria-hidden="true"></i> <strong>Administrador</strong></span>
      @endif
      {{-- não aparece se a pessoa desativou a página ou se o site ainda não tem endereço --}}
      @if ($meuEndereco = auth()->user()->site()->enderecoPublico())
        <a class="btn btn-outline-success font-weight-bold" href="{{ route('site', $meuEndereco->slug) }}"><i class="fas fa-user"></i> Acessar minha página</a>
      @endif
      <a class="btn btn-success font-weight-bold" href="{{ route('assistente') }}"><i class="fas fa-cog"></i> Configurar minha página</a>
    </div>
    @php $meuSite = auth()->user()->site(); @endphp
    @if ($meuSite->desativado_em)
      <div class="alert alert-danger">
        <strong>Seu site foi desativado pela administração</strong> em {{ $meuSite->desativado_em->format('d/m/Y') }} e está fora do ar,
        com as imagens e os arquivos. Nada foi apagado: você pode corrigir o conteúdo e depois pedir à administração que o reative.
        @if ($meuSite->desativado_motivo)
          <div class="mt-2"><strong>Motivo:</strong> {!! nl2br(e($meuSite->desativado_motivo)) !!}</div>
        @endif
      </div>
    @endif
  @elseif (auth()->user()->aluno()?->bloqueado_em)
    <div class="alert alert-danger">
      Seu acesso ao portal foi bloqueado pela administração, e seu site está fora do ar. Você recebeu um e-mail com o motivo.
    </div>
  @elseif (auth()->user()->aluno()?->vinculo_perdido_em)
    {{-- perdeu o vínculo com a sessão aberta: o gate é conferido a cada acesso --}}
    <div class="alert alert-warning">
      Seu vínculo de pós-graduação ou de iniciação científica na {{ config('discentes.unidade') }} terminou: não é mais possível alterar o seu site,
      que continua no ar. Se você voltar com um novo vínculo (por exemplo, no doutorado), o acesso volta com o mesmo site.
    </div>
  @endcan
@endauth
@parent
@endsection
