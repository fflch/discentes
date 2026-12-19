{{-- Campo da página inicial, dentro de um formulário que vai para configuracoes.menu --}}
@php
  $opcoes = collect($prontas)->map(fn ($p) => $p['titulo'])
      ->union($paginas->mapWithKeys(fn ($p) => ['pagina:'.$p->id => $p->titulo]));
@endphp
<div class="form-group">
  <label for="pagina_inicial">Página inicial</label>
  <select class="form-control" id="pagina_inicial" name="pagina_inicial" style="max-width: 30rem" aria-describedby="ajuda-inicial">
    @unless (isset($prontas['lattes']))
      <option value="">Nenhuma: só meu nome{{ isset($inicialAtual) ? '' : ' e departamento' }}</option>
    @endunless
    @foreach ($opcoes as $alvo => $titulo)
      <option value="{{ $alvo }}" @selected(old('pagina_inicial', $inicialAtual ?? $site->inicial($prontas)) === $alvo)>{{ $titulo }}</option>
    @endforeach
  </select>
  <small class="text-muted" id="ajuda-inicial">É a que abre no endereço do seu site. Pode ser qualquer página, mesmo fora do menu.</small>
</div>
