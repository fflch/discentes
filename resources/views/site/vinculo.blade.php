{{-- Vínculo do aluno no site público: "Doutorado · Antropologia Social". Depois que o vínculo termina, diz até quando foi. Recebe $aluno. --}}
@if ($aluno ?? null)
  <p class="{{ $classe ?? 'text-muted' }}">
    {{ $aluno->vinculo() }}
    @if ($aluno->vinculo_perdido_em)
      <small class="d-block text-muted">Vínculo encerrado em {{ $aluno->vinculo_perdido_em->format('m/Y') }}</small>
    @endif
  </p>
@endif
