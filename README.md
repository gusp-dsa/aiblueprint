# Laravel AI Blueprint

Compilador determinístico de um contrato JSON para criar um painel administrativo em Laravel 12 com Filament 4 e Spatie Permission 6. A IA descreve o sistema em `blueprint.json`; o pacote gera migrations, Models, Policies, telas CRUD, indicadores e permissões.

## Comece com um único pedido à IA

Conecte à sua IA:

1. Um plugin com acesso a este repositório privado no GitHub.
2. Um plugin ou ambiente com terminal e acesso a arquivos, capaz de executar PHP 8.3+ e Composer 2. Um plugin apenas de GitHub consegue ler e editar código, mas **não executa** `composer` ou `artisan`.

Depois envie um pedido como este, substituindo os trechos entre colchetes:

> Construa em [pasta ou projeto] um sistema de [descrição do sistema]. O email do administrador será [email]. Leia [AI_SETUP.md](AI_SETUP.md) no repositório `gusp-dsa/aiblueprint` e execute o fluxo completo com seus plugins: prepare Laravel 12, instale o pacote, crie e valide `blueprint.json`, compile a aplicação e verifique o painel. Não me peça para executar comandos. Preserve arquivos existentes e me informe qualquer acesso ou dado indispensável que faltar.

O [AI_SETUP.md](AI_SETUP.md) define a ordem dos comandos, os critérios de conclusão e o tratamento de erros. O [PROMPT_WEB.md](resources/ai-context/PROMPT_WEB.md) contém uma versão para chats web. Após a instalação, `AGENTS.md`, `CLAUDE.md` e a skill `architect` são copiados para o projeto Laravel para orientar a continuação do trabalho.

**O usuário fornece a descrição e, para acesso ao painel, um email administrativo.** A IA faz a instalação, gera o contrato e executa a compilação. A senha do painel e a autenticação do GitHub exigem um canal seguro; não coloque credenciais no prompt, no `composer.json` ou em arquivos versionados. Se não houver plugin capaz de executar PHP/Composer, a IA deve informar essa limitação em vez de declarar o sistema construído.

## Sequência executada pela IA

Em um Laravel 12 novo com banco configurado, a IA instala o pacote a partir da branch `main` do repositório privado:

```sh
composer config repositories.aiblueprint vcs https://github.com/gusp-dsa/aiblueprint.git
composer require blueprint/laravel-ai-blueprint:dev-main
php artisan ai:install
php artisan migrate
php artisan make:filament-user
```

Depois cria `blueprint.json` na raiz do projeto, com base na [gramática do contrato](resources/ai-context/skills/architect/SCHEMA_REFERENCE.md), e executa:

```sh
php artisan ai:validate
php artisan ai:build --admin-email=voce@exemplo.com --admin-role=admin
```

`ai:validate` apenas verifica o JSON. `ai:build` gera o código, executa as migrations das entidades, cria as permissões e atribui ao usuário existente um papel definido no contrato. O nome `admin` não tem privilégio implícito: a matriz `permissions` determina o acesso. A IA deve confirmar o resultado no banco, nas rotas e, quando houver navegador, no painel `/admin`.

O Composer pode solicitar autenticação para ler este repositório privado. A autenticação de um plugin GitHub não é automaticamente compartilhada com o Composer. Consulte a [documentação do Composer para pacotes privados](https://getcomposer.org/doc/articles/authentication-for-private-packages.md). O pacote ainda não está no Packagist; o nome `blueprint/laravel-ai-blueprint` é provisório.

## Escopo e proteção de arquivos

`ai:install` publica as configurações e a migration do Spatie, instala os assets do Filament, cria o painel `/admin`, adapta o modelo `App\Models\User` padrão e instala o contexto de IA. Ele foi feito para um Laravel 12 novo e interrompe a instalação se encontrar arquivos de destino existentes. O Composer instala Filament 4 e Spatie Permission 6 como dependências do pacote.

O contrato aceita campos escalares e `belongsTo`, ações CRUD e indicadores `count`/`sum`. O gerador cria todas as tabelas antes das foreign keys. Policies Laravel controlam o CRUD; widgets e acesso ao painel exigem permissão `view`.

A primeira compilação recusa arquivos de destino existentes. Um manifesto registra o hash do blueprint. Repetir `ai:build` com o mesmo conteúdo reaplica migrations pendentes e garante as permissões. Alterar o contrato ou arquivos gerados após a primeira compilação é bloqueado para evitar perda de código e alterações destrutivas no esquema.

Este pacote ainda não passou por um teste de execução em um projeto Laravel. A IA que construir um sistema com ele deve executar e relatar as verificações no ambiente de destino.
