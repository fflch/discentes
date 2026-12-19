{{--
  Cores e acabamento por cima da skin fflch: base clara e neutra, com a cor da paleta só nos detalhes.
  A skin chama a cor principal de "--fflch-blue"; aqui ela vale a cor da paleta, seja qual for.
--}}
@php
  $cores = App\Support\Paleta::atual($paletaSite ?? null);
  // caminho sem o domínio: o navegador só usa como molde uma imagem do mesmo endereço da página
  $logo = fn ($nome) => parse_url(asset("vendor/laravel-usp-theme/skins/fflch/images/{$nome}"), PHP_URL_PATH);
@endphp
<style>
  html:root {
    --fflch-blue: {{ $cores['cor'] }};
    --fflch-blue-600: {{ $cores['escura'] }};
    --fflch-blue-800: {{ $cores['escura'] }};
    --fflch-blue-50: {{ $cores['fundo'] }};
    --fflch-accent: {{ $cores['destaque'] }};
    --fflch-ink: #24272b;
    --fflch-muted: #5f6368;
    --fflch-line: #e4e2dd;
    --fflch-menu: {{ $cores['cor'] }}12; /* a cor da paleta, quase transparente (7%) */
  }
  body { color: var(--fflch-ink); }

  /* Logos: a imagem sai da área visível e vira o molde (mask) de um fundo com a cor da paleta */
  html #skin_header .fflch-logo-img, html #skin_header .fflch-logo-usp-img {
    object-position: -100vw 0; background: var(--fflch-blue); transition: background-color .2s;
    -webkit-print-color-adjust: exact; print-color-adjust: exact;
  }
  html #skin_header .fflch-logo-img { -webkit-mask: url({{ $logo('logo_fflch.png') }}) center / contain no-repeat; mask: url({{ $logo('logo_fflch.png') }}) center / contain no-repeat; }
  html #skin_header .fflch-logo-usp-img { -webkit-mask: url({{ $logo('usp.png') }}) center / contain no-repeat; mask: url({{ $logo('usp.png') }}) center / contain no-repeat; }

  /* Menu claro, com um véu da cor da paleta para se separar do conteúdo */
  html #menu { background: var(--fflch-menu); color: var(--fflch-ink); box-shadow: none; border-top: 1px solid var(--fflch-line); border-bottom: 1px solid var(--fflch-line); }
  html #menu .fflch-navbar .nav-link, html #menu .fflch-navbar .navbar-brand { color: var(--fflch-ink); font-size: .95rem; font-weight: 500; letter-spacing: 0; text-transform: none; }
  html #menu .fflch-navbar .nav-link:hover, html #menu .fflch-navbar .nav-link:focus, html #menu .fflch-navbar .show > .nav-link { color: var(--fflch-blue); background: #fff; }
  html #menu .fflch-navbar .nav-link.active { color: var(--fflch-blue); background: transparent; font-weight: 700; }
  html #menu .fflch-navbar .nav-link:focus-visible { outline-color: var(--fflch-blue); }
  html #menu .fflch-navbar .navbar-toggler { color: var(--fflch-ink); border-color: var(--fflch-line); letter-spacing: 0; text-transform: none; font-size: .95rem; }
  html #menu .fflch-navbar .navbar-toggler:hover, html #menu .fflch-navbar .navbar-toggler:focus { background: #fff; }
  html #menu .fflch-navbar .navbar-toggler .navbar-toggler-icon { filter: invert(1) brightness(.2); } /* o ícone do tema é branco */
  html #menu:not(:has(.nav-link)) { border-bottom: 0; } /* visitante na lista geral: menu sem itens */
  html #menu:not(:has(.nav-link)) .fflch-navbar { display: none; }
  @media (max-width: 575.98px) {
    html #menu .fflch-navbar .navbar-nav .dropdown-menu { background: #fff; border-left-color: var(--fflch-line); }
    html #menu .fflch-navbar .navbar-nav .dropdown-menu .dropdown-item,
    html #menu .fflch-navbar .navbar-nav .dropdown-menu .dropdown-item:hover,
    html #menu .fflch-navbar .navbar-nav .dropdown-menu .dropdown-item:focus,
    html #menu .fflch-navbar .navbar-nav .dropdown-menu .dropdown-item.active { color: var(--fflch-ink); }
    html #menu .fflch-navbar .navbar-nav .dropdown-menu .dropdown-item svg,
    html #menu .fflch-navbar .navbar-nav .dropdown-menu .dropdown-item i,
    html #menu .fflch-navbar .navbar-nav .dropdown-menu .dropdown-header { color: var(--fflch-muted); }
  }

  /* Rodapé claro */
  html .footer-fflch { background: var(--fflch-blue-50); color: var(--fflch-muted); border-top: 1px solid var(--fflch-line); }
  html .footer-fflch .fflch-footer-title { color: var(--fflch-ink); }
  html .footer-fflch a, html .footer-fflch a:hover, html .footer-fflch a:focus { color: var(--fflch-ink); border-bottom-color: var(--fflch-muted); }

  /* Links e botões do Bootstrap */
  html a { color: var(--fflch-blue); }
  html a:hover { color: var(--fflch-blue-800); }
  html .conteudo-site a { text-decoration: underline; }
  html .btn-primary { background: var(--fflch-blue); border-color: var(--fflch-blue); color: #fff; }
  html .btn-primary:hover, html .btn-primary:focus, html .btn-primary:not(:disabled):not(.disabled):active { background: var(--fflch-blue-800); border-color: var(--fflch-blue-800); color: #fff; }
  html .btn-outline-primary { border-color: var(--fflch-blue); color: var(--fflch-blue); }
  html .btn-outline-primary:hover, html .btn-outline-primary:focus, html .btn-outline-primary:not(:disabled):not(.disabled):active { background: var(--fflch-blue); border-color: var(--fflch-blue); color: #fff; }
  html .btn-primary:focus-visible, html .btn-outline-primary:focus-visible { box-shadow: 0 0 0 3px var(--fflch-accent); }
  html .btn-link { color: var(--fflch-blue); }
  html .card, html .card-header { border-color: var(--fflch-line); }
  html .card-header { background: var(--fflch-blue-50); }
  html .form-control:focus { border-color: var(--fflch-blue); box-shadow: 0 0 0 1px var(--fflch-blue); }
  html input[type=radio], html input[type=checkbox] { accent-color: var(--fflch-blue); }
</style>
