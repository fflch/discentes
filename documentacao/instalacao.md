# Instalação e operação

## Desenvolvimento com Docker

    cp .env.example .env
    docker compose up --build -d
    docker exec -it discentes composer install
    docker exec -it discentes php artisan key:generate
    docker exec -it discentes php artisan migrate
    docker exec -it discentes php artisan alunos:sync
    docker exec -it discentes php artisan lattes:sync
    docker exec -it discentes php artisan extensao:sync

Acesse http://127.0.0.1:8000. Portas (as mesmas do sistema dos docentes, que não pode estar no ar ao mesmo tempo): app 8000, phpMyAdmin 8081, mailpit 8025
(e-mails enviados), selenium 7900, `senhaunica-faker` 3141.

## `.env`

| Variável | O que é |
| --- | --- |
| `REPLICADO_HOST`, `_PORT`, `_DATABASE`, `_USERNAME`, `_PASSWORD` | Conexão com o replicado |
| `REPLICADO_CODUNDCLG` | Código da unidade (8 = FFLCH) |
| `SENHAUNICA_KEY`, `_SECRET`, `_CALLBACK_ID` | Senha única. Em desenvolvimento, o `senhaunica-faker`, com `127.0.0.1 auth.local` no `/etc/hosts` |
| `SENHAUNICA_ADMINS` | Números USP dos admins, separados por vírgula |
| `DISCENTES_COTA_MB` | Espaço de cada aluno, em MB. Padrão: **200** |
| `DISCENTES_UNIDADE` | Nome da unidade nas mensagens. Padrão: FFLCH |
| `MAIL_*` | Servidor de e-mail, para os avisos de bloqueio e desativação |

## Sincronizações agendadas

| Comando | Horário | O que faz |
| --- | --- | --- |
| `alunos:sync` | 03:00 | Alunos de pós e de IC, e-mails; marca quem perdeu o vínculo |
| `lattes:sync` | 04:00 | Lattes dos alunos com vínculo e de quem tem site (só os que mudaram) |
| `extensao:sync` | 04:30 | Cursos de cultura e extensão que esses mesmos alunos ministraram ou concluíram com aprovação |

O serviço `scheduler` do `docker-compose.yml` roda as três. Sem ele, no cron do servidor:

    * * * * * cd /caminho/discentes && php artisan schedule:run >> /dev/null 2>&1

A saída fica em `storage/logs/alunos-sync.log`, `lattes-sync.log` e `extensao-sync.log`. Para conferir: `php artisan schedule:list`.

## Produção

- `APP_URL` com `https` e `APP_DEBUG=false`.
- O sistema confia nos cabeçalhos `X-Forwarded-*` (`bootstrap/app.php`): deixe o container acessível só pelo proxy reverso.
- Rode um segundo container da mesma imagem com `php artisan schedule:work`.
- Fotos, imagens e arquivos ficam em `storage/app/private`. Monte um volume nessa pasta ou use `FILESYSTEM_DISK=s3`. Com a cota de
  200 MB por aluno, o pior caso cresce com o número de alunos com site: acompanhe em **Administração > Uso de disco**.
- Configure o `MAIL_*` de verdade: sem ele, bloqueios e desativações funcionam, mas o aluno não é avisado.
- Imagens e arquivos são servidos com cache de uma hora (e não de um ano, como no docentes), para que a desativação de um site tire
  os anexos do ar logo.

A cada tag, `.github/workflows/docker.yml` publica a imagem em `ghcr.io/<repositório>:<tag>`.
