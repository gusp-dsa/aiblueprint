# AI Blueprint — instruções do projeto

Se o usuário pediu para construir um sistema, conduza o trabalho até um painel verificado. Execute você mesmo os comandos com as ferramentas disponíveis; não transfira ao usuário etapas de Composer ou Artisan. O fluxo completo está em `vendor/blueprint/laravel-ai-blueprint/AI_SETUP.md`.

1. Leia `.agents/skills/architect/SKILL.md` e `SCHEMA_REFERENCE.md`. Use a descrição do usuário para escrever `blueprint.json` na raiz. Na estrutura inicial, este é o único arquivo de aplicação escrito manualmente pela IA.
2. Confira banco e migrations. Crie um usuário do Filament com `php artisan make:filament-user` usando entrada segura para a senha. Nunca grave senha ou token no repositório ou em argumentos de shell. Se faltarem email ou canal seguro, solicite somente esse dado ou acesso.
3. Execute `php artisan ai:validate` e corrija o contrato até passar. Depois execute `php artisan ai:build --admin-email=<email> --admin-role=<papel>` com um papel existente que tenha permissão `view`.
4. Verifique migrations, arquivos gerados, rotas `/admin` e, se houver navegador, login e um CRUD autorizado. Relate resultados reais e limitações.

Não edite migrations, Models, Policies ou Resources gerados. Para regras específicas posteriores, use `app/Domain/` somente quando solicitadas. Preserve arquivos existentes; não force instalação nem execute migrations destrutivas para contornar erros.
