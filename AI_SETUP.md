# AI_SETUP.md — construção por agente

Este arquivo é o ponto de entrada para uma IA que recebeu a descrição de um sistema e deve entregar um Laravel funcional usando o AI Blueprint. O usuário descreve o sistema e informa onde criá-lo; **a IA executa os comandos**. Não peça ao usuário para copiar arquivos ou rodar Composer/Artisan.

## Capacidades e entradas

- Use um plugin ou ferramenta com acesso ao GitHub privado `gusp-dsa/aiblueprint` para ler este repositório.
- Use um ambiente de execução com terminal, filesystem, PHP 8.3+, Composer 2 e acesso ao banco. O plugin do GitHub, sozinho, não executa PHP nem cria arquivos no computador do usuário. Se não existir um executor, conecte um plugin apropriado ou informe precisamente o bloqueio; não simule a construção.
- Receba a descrição do sistema e, para liberar o painel, o email do administrador. Se faltar um dado que afete o contrato, pergunte apenas o necessário. Credenciais do GitHub e senha do painel devem usar o mecanismo seguro do ambiente, nunca o `composer.json`, o `blueprint.json`, o histórico de shell ou o repositório.

## Fluxo que a IA executa

1. **Inspecione o destino.** Confira diretório, instruções locais, Git e existência de `artisan`. Preserve trabalho existente. Se não houver projeto, crie um Laravel 12 em diretório novo com `composer create-project laravel/laravel <diretorio> "^12.0"`. O instalador foi feito para o modelo `User` padrão; se houver customização ou arquivo de destino existente, pare e explique o conflito.
2. **Prepare o ambiente.** Verifique `php -v` e `composer --version`. Configure um banco acessível no `.env`; para um projeto novo, SQLite é a escolha mais simples quando disponível. Não sobrescreva credenciais existentes. Confirme que Composer consegue ler o repositório privado. A autenticação do plugin GitHub não autentica automaticamente o Composer.
3. **Instale o pacote na raiz do Laravel.** Execute:
   ```sh
   composer config repositories.aiblueprint vcs https://github.com/gusp-dsa/aiblueprint.git
   composer require blueprint/laravel-ai-blueprint:dev-main
   php artisan ai:install
   php artisan migrate
   ```
   Se Composer pedir autenticação, use o gerenciador de credenciais do ambiente ou solicite a conexão com acesso de leitura ao repositório; não peça token em texto no chat. Se algum comando falhar, investigue a causa e não avance como se tivesse passado.
4. **Crie o usuário do painel.** Execute `php artisan make:filament-user` no terminal interativo. Use o email do administrador informado pelo usuário e uma senha fornecida por canal seguro ou gerada de forma criptograficamente segura e entregue por canal privado. Não passe senha em argumento de linha de comando, arquivo versionado ou log. Registre o email para a etapa de build. Se não houver meio seguro de fornecer a senha, solicite-o antes de criar a conta.
5. **Escreva o contrato.** Leia `.agents/skills/architect/SKILL.md` e `SCHEMA_REFERENCE.md` instalados no projeto. Converta a descrição do usuário em `blueprint.json` na raiz. Na estrutura inicial, este é o único arquivo de aplicação que a IA escreve manualmente. Não invente entidades, permissões ou regras de negócio.
6. **Valide e compile.** Execute `php artisan ai:validate`; corrija o JSON até passar. Depois execute `php artisan ai:build --admin-email=<email> --admin-role=<papel>`, escolhendo um papel existente no contrato que tenha pelo menos uma permissão `view`. Não rode o build após uma validação com erro.
7. **Verifique o resultado.** Confirme o código gerado em `app/Models`, `app/Policies`, `app/Filament/Resources` e `database/migrations`; confira `php artisan migrate:status` e as rotas do painel com `php artisan route:list --path=admin`. Se houver plugin de navegador, abra `/admin` e teste o login e um CRUD permitido ao papel. Relate apenas verificações que realmente executou.

## Recuperação e conclusão

- `ai:install` e `ai:build` recusam sobrescrever arquivos existentes. Investigue o conflito; não use `--force`, delete arquivos ou refaça migrations para contorná-lo.
- Erro de JSON ou contrato: corrija somente `blueprint.json` e repita `ai:validate`.
- Falha de Composer, banco, credenciais ou runtime: informe a causa e o acesso necessário. Não declare o sistema pronto.
- Ao terminar, informe o diretório ou URL do projeto, o email do administrador, o que foi gerado, quais comandos e verificações passaram e eventuais limitações. Não publique nem faça deploy sem solicitação do usuário.

A automação dispensa trabalho manual de programação, mas exige um executor com PHP/Composer, acesso ao repositório privado e um meio seguro para as credenciais. Este pacote ainda não teve um teste de execução em Laravel; o agente deve validar o fluxo no ambiente em que construir o projeto.
