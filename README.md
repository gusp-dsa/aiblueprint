# Laravel AI Blueprint

Compilador determinístico de um contrato JSON compacto para um painel administrativo Laravel 12 com Filament 4 e Spatie Permission 6. O pacote gera migrations, Models, Policies, Resources CRUD, indicadores e seeder de permissões. PHP 8.3+ é necessário.

## Instalação em Laravel novo

Este repositório ainda precisa ser publicado sob um nome Composer definitivo. Em desenvolvimento local, descompacte o pacote ao lado do projeto Laravel, acrescente ao `composer.json` do Laravel (ajuste o caminho se necessário) e execute `composer require blueprint/laravel-ai-blueprint:*@dev`:

```json
"repositories": [{"type": "path", "url": "../laravel-ai-blueprint"}]
```

Depois:

```sh
php artisan ai:install
php artisan migrate
php artisan make:filament-user
```

`ai:install` publica a configuração e migration do Spatie, instala assets Filament, cria o painel `/admin`, acrescenta `HasRoles` e `FilamentUser` ao modelo `App\Models\User` padrão e copia os manuais para Codex, Cursor, Windsurf, Claude Code e chats web. A migration inicial do Laravel cria a tabela `users` antes do comando `make:filament-user`. A instalação interrompe quando encontra arquivos de destino existentes. Revise a alteração do modelo User antes de usar em projeto com autenticação customizada.

Crie `blueprint.json` a partir do contrato em `.agents/skills/architect/SCHEMA_REFERENCE.md`; há também um exemplo em `examples/blueprint.json`. Então:

```sh
php artisan ai:validate
php artisan ai:build --admin-email=voce@exemplo.com --admin-role=admin
```

O usuário informado deve existir e o papel deve constar em `roles`. `ai:build` aceita a ausência das opções administrativas; nesse caso, atribua um papel depois por `assignRole()` para permitir acesso ao painel. As opções evitam passar senhas na linha de comando. O comando executa `migrate` e o seeder de permissões. O papel `admin` não é especial: seu acesso depende da matriz do contrato.

## Escopo e proteção de arquivos

O contrato aceita campos escalares e `belongsTo`, ações CRUD e indicadores `count`/`sum`. O gerador cria uma migration com todas as tabelas antes das foreign keys, permitindo referências cruzadas. Permissões são aplicadas por Policies Laravel e os widgets verificam a permissão `view`. O painel exige uma permissão `view` para login.

A primeira compilação recusa qualquer arquivo de destino existente. Um manifesto registra o hash do blueprint; execuções seguintes com o mesmo conteúdo apenas reaplicam migrations pendentes e sincronizam permissões. Mudanças posteriores no contrato ou código gerado são bloqueadas. Evolução de esquema, exclusão de entidades, regras de negócio específicas e adaptação a autenticação já customizada exigem trabalho explícito fora do compilador inicial.

O pacote não foi publicado no Packagist. O nome `blueprint/laravel-ai-blueprint` é provisório até a publicação.
