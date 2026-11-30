# Sankaku Admin

Área administrativa da Sankaku (Laravel 12 + PostgreSQL + Breeze/Blade/Tailwind).
Os professores têm login e controlam: **alunos**, **graduações** (faixa atual e datas), **aulas com chamada** e **assiduidade**.

## Como rodar

```bash
composer install
npm install && npm run build      # ou npm run dev
cp .env.example .env              # já vem com pgsql configurado; falta só a senha
php artisan key:generate
```

No `.env`, ajuste a conexão com o Postgres (o banco precisa existir):

```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=sankaku_admin
DB_USERNAME=postgres
DB_PASSWORD=...
```

```bash
# criar o banco (uma vez):  createdb -U postgres sankaku_admin
php artisan migrate --seed          # tabelas + horários reais da turma (seg/qua 8h e 20h, sáb 10h30)
php artisan sankaku:professor --admin   # cria o primeiro administrador (pergunta nome, e-mail e senha)
php artisan serve
```

Não existe cadastro público. O primeiro administrador sai do comando acima; depois, os administradores criam os professores
em **Professores** no menu (ou com `php artisan sankaku:professor`; rodar de novo com o mesmo e-mail redefine a senha).

## Perfis

| | Professor | Administrador |
|---|---|---|
| Cadastrar/editar alunos, registrar graduações, fazer chamada, ver assiduidade | sim | sim |
| Remover aluno, graduação ou aula | não | sim |
| Gerenciar horários das turmas | não | sim |
| Gerenciar usuários (criar, trocar perfil/senha, remover) | não | sim |

O sistema não deixa remover nem rebaixar o último administrador.

## Regras de negócio

- **Faixa atual** = graduação mais recente (por data). Cada graduação guarda faixa, grau, data, professor que registrou e observação. O histórico completo fica no perfil do aluno.
- **Menores de 18 anos** exigem responsável (nome e telefone).
- **Chamada**: crie a aula (data + horário da turma) e marque Presente / Ausente / Falta justificada para cada aluno ativo. Salvar de novo atualiza; não duplica. Duas aulas no mesmo dia e horário reabrem a mesma chamada.
- **Assiduidade** = presenças ÷ (presenças + faltas) no período. Faltas justificadas não contam. Alerta (vermelho) abaixo de 50% com pelo menos 4 aulas registradas — ver `App\Services\AttendanceReport`.
- Remover aluno é **exclusão lógica**: o histórico de presença continua.

## Testes

```bash
php artisan test      # usa SQLite em memória; não mexe no Postgres
```

## Dados pessoais (LGPD)

O sistema guarda nome, nascimento, contato e responsável de menores. Não guarda saúde nem documentos.
Antes de usar em produção: HTTPS, senha forte para os professores, backups do banco e política de retenção/exclusão alinhada à política de privacidade do site.

## Deploy automático (GitHub Actions → VPS)

A cada push na `main`: o Actions roda os testes e, se passarem, entra na VPS por SSH e executa `deploy/deploy.sh`
(git reset, composer, build, migrations em modo manutenção, caches, reload do PHP-FPM).

**Uma vez só**
1. Na VPS (Ubuntu 24.04), como root: baixe e leia `deploy/server-setup.sh` e rode
   `DOMAIN=admin.sankaku.com.br CERT_EMAIL=seu@email bash setup.sh` (o DNS do domínio já deve apontar para a VPS).
   Ele instala Nginx, PHP 8.4, PostgreSQL, Composer e Node; cria o usuário `deploy`, o banco e o `.env` de produção; não mexe em firewall nem em outros sites.
2. Gere uma chave só para o deploy: `ssh-keygen -t ed25519 -f deploy_key -C github-actions` e coloque `deploy_key.pub`
   em `/home/deploy/.ssh/authorized_keys` na VPS.
3. No GitHub (Settings → Secrets and variables → Actions), crie: `DEPLOY_HOST` (IP ou hostname), `DEPLOY_USER` (`deploy`),
   `DEPLOY_SSH_KEY` (conteúdo de `deploy_key`) e `DEPLOY_KNOWN_HOSTS` (saída de `ssh-keyscan -t ed25519 IP_DA_VPS`).
4. Na VPS: `sudo -u deploy php /var/www/sankaku-admin/artisan sankaku:professor --admin` para criar o primeiro administrador.

Sem os secrets, o job de deploy apenas avisa e termina sem erro.
