{{-- E-mail ao aluno sobre bloqueio ou desativação (App\Mail\AvisoModeracao) --}}
<!DOCTYPE html>
<html lang="pt-BR">
<body style="font-family: Arial, sans-serif; color: #24272b; line-height: 1.5; max-width: 600px">
  <p>Olá, {{ $nome }}.</p>

  @switch ($tipo)
    @case ('bloqueio')
      <p>Seu acesso ao portal de páginas dos alunos de pós-graduação e de iniciação científica da {{ $unidade }} foi <strong>bloqueado</strong>
        pela administração. Seu site saiu do ar: as páginas, imagens e arquivos continuam guardados, mas não aparecem para ninguém,
        e você não consegue mais entrar no portal.</p>
      @break
    @case ('desbloqueio')
      <p>Seu acesso ao portal de páginas dos alunos da {{ $unidade }} foi <strong>liberado</strong>. Você pode entrar de novo com a senha única,
        enquanto tiver vínculo de pós-graduação ou de iniciação científica.</p>
      @break
    @case ('desativacao')
      <p>Seu site no portal de páginas dos alunos da {{ $unidade }} foi <strong>desativado</strong> pela administração. As páginas, imagens
        e arquivos continuam guardados, mas não aparecem para ninguém. Você ainda pode entrar no portal e corrigir o conteúdo; depois,
        fale com a administração para reativá-lo.</p>
      @break
    @case ('reativacao')
      <p>Seu site no portal de páginas dos alunos da {{ $unidade }} foi <strong>reativado</strong> e está no ar de novo.</p>
      @break
  @endswitch

  @if ($motivo)
    <p><strong>Motivo:</strong></p>
    <blockquote style="margin: 0 0 1rem; padding: .75rem 1rem; border-left: 4px solid #062b6f; background: #eef2fa">{!! nl2br(e($motivo)) !!}</blockquote>
  @endif

  <p>O portal é uma vitrine da pesquisa feita na pós-graduação e na iniciação científica: o conteúdo deve ter relação com a universidade
    e com a sua atividade acadêmica.</p>
  <p><a href="{{ route('home') }}">{{ route('home') }}</a></p>
  <p style="color: #5d6a85; font-size: 13px">Esta mensagem foi enviada automaticamente. Dúvidas: responda à administração da {{ $unidade }}.</p>
</body>
</html>
