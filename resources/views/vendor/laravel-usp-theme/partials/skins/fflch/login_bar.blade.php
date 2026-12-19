{{-- Cópia da barra de login do tema. Única mudança: no site de um aluno, o endereço dele e as bandeiras dos idiomas à esquerda ($topo, do SiteController) --}}
@section('skin_login_bar')

<div class="fflch-login-bar">
    <div class="fflch-login-bar-start">
        @isset ($topo['endereco'])
            {{-- para o público divulgar; o script está em site/layout.blade.php --}}
            <div class="endereco-site">
                <a href="{{ $topo['endereco'] }}">{{ Str::after($topo['endereco'], '://') }}</a>
                <button type="button" id="copiar-endereco" data-link="{{ $topo['endereco'] }}" title="Copiar endereço" aria-label="Copiar endereço"><i class="far fa-copy" aria-hidden="true"></i></button>
                <small id="endereco-copiado" role="status"></small>
            </div>
        @endisset
        @if (! empty($topo['idiomas']))
            {{-- só com outros idiomas ligados: cada bandeira leva à página inicial daquele idioma --}}
            <nav class="idiomas-site" aria-label="Idiomas / Languages">
                @foreach ($topo['idiomas'] as $opcao)
                    <a href="{{ $opcao['url'] }}" hreflang="{{ $opcao['codigo'] }}" lang="{{ $opcao['codigo'] }}" title="{{ $opcao['nome'] }}" @if ($opcao['atual']) aria-current="page" @endif>
                        @include('partials.bandeira', ['codigo' => $opcao['codigo']])<span class="sr-only">{{ $opcao['nome'] }}</span>
                    </a>
                @endforeach
            </nav>
        @endif
    </div>

    <div class="fflch-login-bar-end">
        @auth
            @php
                $fflchUserName = trim((string) (Auth::user()->name ?? ''));
                $fflchUserEmail = trim((string) (Auth::user()->email ?? ''));
                $fflchNameParts = preg_split('/\s+/u', $fflchUserName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $fflchInitials = mb_strtoupper(
                    mb_substr($fflchNameParts[0] ?? '', 0, 1) .
                    (count($fflchNameParts) > 1 ? mb_substr(end($fflchNameParts), 0, 1) : '')
                );
            @endphp
            <div class="fflch-user" title="{{ $fflchUserName }}{{ $fflchUserEmail ? ' - ' . $fflchUserEmail : '' }}">
                <span class="fflch-user-avatar" aria-hidden="true">
                    @if ($fflchInitials !== '')
                        {{ $fflchInitials }}
                    @else
                        <i class="fas fa-user"></i>
                    @endif
                </span>
                <span class="fflch-user-info">
                    <span class="fflch-user-name">{{ $fflchUserName }}</span>
                    @if ($fflchUserEmail !== '')
                        <span class="fflch-user-email">{{ $fflchUserEmail }}</span>
                    @endif
                </span>
            </div>
            @include('laravel-usp-theme::partials.login_bar.logout_link')
        @else
            <span class="fflch-guest"><i class="fas fa-user-circle"></i> Não autenticado</span>
            @include('laravel-usp-theme::partials.login_bar.login_link')
        @endauth
    </div>
</div>
@endsection
