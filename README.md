# Discentes

Portal em que alunos de **pós-graduação** e de **iniciação científica** da FFLCH criam a própria página, como vitrine da pesquisa que fazem.
Adaptado do sistema dos docentes: mesmas ferramentas de edição, com regras próprias para alunos.

- Entra quem tem vínculo ativo de pós ou de IC na unidade (e os admins). Na IC, só alunos de graduação da própria unidade. Quem perde o vínculo não entra mais, mas o site continua no ar;
  quem volta com outro vínculo recupera o mesmo site (o controle é pelo número USP).
- A página inicial explica o portal, mostra quantos discentes de pós e de IC têm vínculo ativo e quantos deles têm página, e lista só os que criaram o site.
- Cada aluno tem 200 MB para imagens e arquivos (`DISCENTES_COTA_MB`), com tamanhos e soma na aba "Arquivos".
- O admin vê os alunos que podem criar sites (na IC, com curso e habilitação), os sites criados (com a situação do vínculo do dono),
  com filtro para os de quem perdeu o vínculo, o uso de disco; pode desativar sites e bloquear alunos (com aviso por e-mail) e apagar sites de vez.
- Páginas automáticas: o Lattes e os cursos de cultura e extensão (os que o aluno ministrou e os que concluiu com aprovação), copiados de todos
  os alunos com vínculo. Em cada uma, o aluno escolhe quais blocos aparecem, em que ordem e quais vêm fechados.
- Na lista de alunos, o admin filtra e vê quem ministrou ou concluiu cursos de extensão.

Início rápido:

    cp .env.example .env
    docker compose up --build -d
    docker exec -it discentes composer install
    docker exec -it discentes php artisan key:generate
    docker exec -it discentes php artisan migrate
    docker exec -it discentes php artisan alunos:sync
    docker exec -it discentes php artisan lattes:sync
    docker exec -it discentes php artisan extensao:sync

Acesse http://127.0.0.1:8000. A documentação técnica está em [documentacao/](documentacao/README.md). O tutorial para os alunos fica em `docs/` e é publicado pelo GitHub Pages em https://fflch.github.io/discentes/.
