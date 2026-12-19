{{-- Linhas de pesquisa e projetos, juntos quando vêm um depois do outro. Cada lista abre e fecha; a primeira que não está
     em $fechadas (as que a pessoa quer fechadas) já vem aberta. Recebe $chaves (linhas, projetos ou as duas, na ordem),
     $id (a primeira seção leva o id do índice), $titulo e $fechadas. --}}
@php $abrir = array_values(array_diff($chaves, $fechadas ?? []))[0] ?? null; $listas = ['linhas' => ['Linhas de pesquisa', $lattes->perfil['linhas'] ?? []], 'projetos' => ['Projetos', $lattes->perfil['projetos'] ?? []]]; @endphp
<section @if ($id) id="pesquisa" @endif>
  <h2>{{ $titulo }}</h2>
  @foreach ($chaves as $chave)
    @php [$nome, $itens] = $listas[$chave]; @endphp
    <details class="lista" @if ($chave === $abrir) open @endif>
      <summary>{{ $nome }} <span>{{ count($itens) }}</span></summary>
      <ol class="itens">
        @foreach ($itens as $i)
          <li>
            @isset ($i['inicio'])
              <span class="ano">{{ $i['inicio'] }}</span>
            @endisset
            <div>
              <span class="titulo">{{ $i['titulo'] }}</span>
              @isset ($i['inicio'])
                <span class="suave">{{ implode(' · ', array_filter([$i['natureza'] ?? null, $i['fim'] ? 'Até '.$i['fim'] : (($i['desativado'] ?? false) ? 'Desativado' : 'Em andamento'), implode(', ', $i['financiadores'])])) }}</span>
              @endisset
              @if ($i['descricao'])
                <p class="descricao">{{ $i['descricao'] }}</p>
              @endif
            </div>
          </li>
        @endforeach
      </ol>
    </details>
  @endforeach
</section>
