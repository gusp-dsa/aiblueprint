# Laravel AI Blueprint

Compilador determinístico de um contrato JSON para criar um painel administrativo em Laravel 12 com Filament 4 e Spatie Permission 6. O pacote gera migrations, Models, Policies, telas CRUD, indicadores e permissões.

## Requisitos

- PHP 8.3 ou superior e Composer 2.
- Um projeto **Laravel 12 novo**, com a conexão de banco configurada no arquivo `.env`.
- Acesso ao repositório privado [gusp-dsa/aiblueprint](https://github.com/gusp-dsa/aiblueprint). O pacote ainda não está no Packagist.

> O comando `ai:install` altera o modelo `App\Models\User` e registra um painel no projeto. Ele foi feito para a estrutura padrão de um Laravel novo e interrompe a instalação se encontrar arquivos de destino existentes.

## Instalação passo a passo

### 1. Crie ou abra um projeto Laravel 12

Se ainda não tiver um projeto:

```sh
composer create-project laravel/laravel meu-sistema "^12.0"
cd meu-sistema
```

Confira a conexão do banco em `.env` antes de executar migrations. Se já tiver um Laravel 12 novo, execute os próximos comandos na raiz dele, onde fica o arquivo `artisan`.

### 2. Instale o pacote a partir do GitHub

Como o repositório é privado e não está no Packagist, registre-o como repositório VCS do projeto e instale a branch `main`:

```sh
composer config repositories.aiblueprint vcs https://github.com/gusp-dsa/aiblueprint.git
composer require blueprint/laravel-ai-blueprint:dev-main
```

O Composer pode solicitar autenticação do GitHub. A conta ou o token usado precisa ter **acesso de leitura** a este repositório. Não coloque o token no `composer.json` do projeto. Consulte a [documentação de autenticação do Composer](https://getcomposer.org/doc/articles/authentication-for-private-packages.md) se o acesso falhar.

O Composer instala Filament 4 e Spatie Permission 6 como dependências do pacote e registra automaticamente o service provider que disponibiliza os comandos `ai:*`.

### 3. Prepare o painel e o banco

```sh
php artisan ai:install
php artisan migrate
php artisan make:filament-user
```

- `ai:install` publica as configurações e a migration de permissões, instala os assets do Filament, cria o painel em `/admin`, adapta o modelo `User` padrão para papéis e acesso ao painel e copia os manuais para os agentes de IA.
- `migrate` cria as tabelas padrão do Laravel e do Spatie. A tabela `users` precisa existir antes de criar o usuário.
- `make:filament-user` pede nome, email e senha. **Anote o email:** você o informará no `ai:build`. Esse usuário ainda não terá acesso ao painel até receber um papel com permissão `view`.

### 4. Descreva e valide o sistema

Crie `blueprint.json` na raiz do Laravel. Para começar com o exemplo, copie `vendor/blueprint/laravel-ai-blueprint/examples/blueprint.json` para `blueprint.json` e adapte o conteúdo ao seu sistema. A gramática completa está em `.agents/skills/architect/SCHEMA_REFERENCE.md` após `ai:install`.

```sh
php artisan ai:validate
```

Esse comando apenas verifica o JSON e informa os erros; não cria tabelas nem arquivos. Corrija todos os erros antes de continuar.

### 5. Compile e conceda acesso ao usuário

Use o mesmo email criado no passo 3. O exemplo de `blueprint.json` define o papel `admin`:

```sh
php artisan ai:build --admin-email=voce@exemplo.com --admin-role=admin
```

`ai:build` gera o código, executa a migration das entidades, cria as permissões e atribui o papel informado ao usuário existente. Use outro valor em `--admin-role` se o seu contrato definir outro papel. O nome `admin` não concede privilégios especiais por si só: a matriz `permissions` de cada entidade determina o acesso. Também é possível executar `php artisan ai:build` sem essas opções e atribuir um papel manualmente depois.

Para acessar o painel em desenvolvimento:

```sh
php artisan serve
```

Abra [http://127.0.0.1:8000/admin](http://127.0.0.1:8000/admin) e entre com o usuário criado no passo 3.

## Escopo e proteção de arquivos

O contrato aceita campos escalares e `belongsTo`, ações CRUD e indicadores `count`/`sum`. O gerador cria todas as tabelas antes das foreign keys, permitindo referências cruzadas. Policies Laravel controlam o CRUD; os widgets verificam a permissão `view`. O painel exige pelo menos uma permissão `view` para liberar o acesso.

A primeira compilação recusa arquivos de destino existentes. Um manifesto registra o hash do blueprint. Repetir `ai:build` com o mesmo conteúdo reaplica migrations pendentes e garante as permissões. Alterar o contrato ou os arquivos gerados após a primeira compilação é bloqueado para evitar sobrescrever código ou executar alterações destrutivas no esquema. Evoluções de esquema e regras de negócio específicas exigem trabalho explícito fora do compilador inicial.

Este pacote ainda não passou por um teste de execução em um projeto Laravel neste repositório. O nome Composer `blueprint/laravel-ai-blueprint` é provisório até uma publicação formal no Packagist.
