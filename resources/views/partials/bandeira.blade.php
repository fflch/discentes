{{--
  Bandeira de um idioma, desenhada aqui (emojis de bandeira não aparecem no Windows). Recebe $codigo: pt ou uma chave de App\Support\Idiomas::TODOS.
  Idiomas sem um país só (árabe, hebraico) ou sem desenho aqui ficam com a sigla.
--}}
<svg class="bandeira" viewBox="0 0 30 20" width="24" height="16" aria-hidden="true" focusable="false">
  @switch ($codigo)
    @case ('pt')
      <rect width="30" height="20" fill="#009c3b"/><polygon points="15,2.5 27,10 15,17.5 3,10" fill="#ffdf00"/><circle cx="15" cy="10" r="4.6" fill="#002776"/>
      @break
    @case ('en')
      <clipPath id="bandeira-en"><rect width="30" height="20"/></clipPath>
      <g clip-path="url(#bandeira-en)">
        <rect width="30" height="20" fill="#012169"/>
        <path d="M0,0 30,20 M30,0 0,20" stroke="#fff" stroke-width="4"/>
        <path d="M0,0 30,20 M30,0 0,20" stroke="#c8102e" stroke-width="1.5"/>
        <path d="M15,0 v20 M0,10 h30" stroke="#fff" stroke-width="6"/>
        <path d="M15,0 v20 M0,10 h30" stroke="#c8102e" stroke-width="3.5"/>
      </g>
      @break
    @case ('es')
      <rect width="30" height="20" fill="#aa151b"/><rect y="5" width="30" height="10" fill="#f1bf00"/>
      @break
    @case ('fr')
      <rect width="30" height="20" fill="#ef4135"/><rect width="20" height="20" fill="#fff"/><rect width="10" height="20" fill="#0055a4"/>
      @break
    @case ('de')
      <rect width="30" height="20" fill="#ffce00"/><rect width="30" height="13.34" fill="#dd0000"/><rect width="30" height="6.67" fill="#000"/>
      @break
    @case ('it')
      <rect width="30" height="20" fill="#ce2b37"/><rect width="20" height="20" fill="#f4f5f0"/><rect width="10" height="20" fill="#009246"/>
      @break
    @case ('ru')
      <rect width="30" height="20" fill="#d52b1e"/><rect width="30" height="13.34" fill="#0039a6"/><rect width="30" height="6.67" fill="#fff"/>
      @break
    @case ('zh')
      <rect width="30" height="20" fill="#de2910"/>
      <polygon points="5,2 5.9,4.8 8.8,4.8 6.5,6.5 7.4,9.3 5,7.6 2.6,9.3 3.5,6.5 1.2,4.8 4.1,4.8" fill="#ffde00"/>
      <g fill="#ffde00"><circle cx="10" cy="2" r=".8"/><circle cx="12" cy="4" r=".8"/><circle cx="12" cy="7" r=".8"/><circle cx="10" cy="9" r=".8"/></g>
      @break
    @case ('ja')
      <rect width="30" height="20" fill="#fff"/><circle cx="15" cy="10" r="6" fill="#bc002d"/>
      @break
    @case ('ko')
      <rect width="30" height="20" fill="#fff"/>
      <path d="M10,10 a5,5 0 0 1 10,0 a2.5,2.5 0 0 1 -5,0 a2.5,2.5 0 0 0 -5,0" fill="#cd2e3a"/>
      <path d="M10,10 a5,5 0 0 0 10,0 a2.5,2.5 0 0 1 -5,0 a2.5,2.5 0 0 0 -5,0" fill="#0047a0"/>
      <g stroke="#000" stroke-width="1.2"><path d="M3,4 l3,-2 M4,5.5 l3,-2 M23,2 l3,2 M24,3.5 l3,2 M3,16 l3,2 M4,14.5 l3,2 M23,18 l3,-2 M24,16.5 l3,-2"/></g>
      @break
    @case ('hy')
      <rect width="30" height="20" fill="#f2a800"/><rect width="30" height="13.34" fill="#0033a0"/><rect width="30" height="6.67" fill="#d90012"/>
      @break
    @default
      <rect width="30" height="20" rx="2" fill="#5d6a85"/>
      <text x="15" y="14.2" text-anchor="middle" font-family="Arial, sans-serif" font-size="11" font-weight="700" fill="#fff">{{ strtoupper($codigo) }}</text>
  @endswitch
</svg>
