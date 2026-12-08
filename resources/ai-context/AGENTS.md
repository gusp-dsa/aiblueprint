# AI Blueprint

Neste projeto, a primeira entrega de um sistema administrativo começa em `blueprint.json`. Leia `.agents/skills/architect/SKILL.md` e `SCHEMA_REFERENCE.md` antes de editar o contrato.

- Gere apenas o contrato JSON para a estrutura inicial; não escreva manualmente migrations, Models, Policies ou Resources gerados.
- Execute `php artisan ai:validate` e corrija todos os erros antes de `php artisan ai:build`.
- Não edite arquivos gerados. Para regras específicas posteriores, use `app/Domain/` e integre somente após solicitação.
- Preserve arquivos existentes e não execute migrações destrutivas.
