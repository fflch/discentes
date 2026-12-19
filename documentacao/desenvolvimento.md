# Desenvolvimento

## Onde fica cada regra

| Regra | Código |
| --- | --- |
| Quem entra (aluno com vínculo e não bloqueado, ou admin) | `App\Models\User::autorizado()`, usada no login (`verificaUsuarioLocal`) e no gate `configurar-site` (`AppServiceProvider`) |
| Mensagem para quem não pode entrar | `resources/views/vendor/senhaunica/unavailable.blade.php` (cópia da tela da senha única) |
| Aluno, categorias, vínculo para exibir | `App\Models\Aluno` |
| Site no ar, suspenso, anexos visíveis | `App\Models\Site::publicado()`, `suspenso()`, `anexosVisiveisPara()` |
| Quem aparece na página inicial | `App\Models\Site::scopeListados()` |
| Cota de disco | `App\Support\Cota` e `config/discentes.php` |
| Moderação e e-mails | `App\Support\Moderacao`, `App\Mail\AvisoModeracao`, `resources/views/emails/moderacao.blade.php` |
| Telas do admin | `App\Http\Controllers\AdminController`, `resources/views/admin/` |
| Páginas automáticas (Lattes e cursos de extensão), seus blocos, ordem e o que vem fechado | `App\Support\PaginasProntas`, `sites.secoes_prontas`, `resources/views/components/bloco.blade.php` |
| Cursos de extensão do replicado | `App\Services\ReplicadoExtensao`, `App\Console\Commands\SyncExtensao` |
| Vínculo no alto da tela | `resources/views/layout.blade.php` |

## Banco

- `alunos`: uma linha por número USP. `categoria` (`pos`/`ic`), `nivel`, `programa`, `inicio_vinculo`, `vinculo_perdido_em`,
  `bloqueado_em/_motivo/_por`.
- `sites`: um por número USP, criado no primeiro acesso às configurações. `desativado_em/_motivo/_por` para a moderação.
- `imagens` e `arquivos`: com `tamanho` em bytes, para a cota.
- `lattes`: ligado a `alunos.id`.
- `extensoes`: ligado a `alunos.id`; só para quem ministrou ou concluiu algum curso de extensão.
- `sites.secoes_prontas`: o que cada página automática mostra, em que ordem e o que vem fechado (null = tudo aberto, na ordem padrão).
- `paginas`, `versoes`, `enderecos`, `menu_itens`: iguais aos do docentes.

## Testes

    php artisan test

Usam SQLite em memória (`phpunit.xml`) e simulam o replicado e o envio de e-mails. Além dos herdados do docentes (editor, menu, Lattes),
`AlunosTest` cobre a sincronização, a perda e a volta do vínculo, a mensagem de acesso negado, a página inicial, as telas do admin e a cota;
`ModeracaoTest` cobre a desativação, o bloqueio, os e-mails e o sumiço de imagens e arquivos; `ExtensaoTest`, a sincronização dos cursos
de extensão, a página e o filtro do admin; `SecoesProntasTest`, a escolha dos blocos das páginas automáticas.
