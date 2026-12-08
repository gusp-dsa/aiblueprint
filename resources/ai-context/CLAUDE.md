# AI Blueprint

Se o usuário pediu um sistema, execute o fluxo inteiro com suas ferramentas; não pare após gerar `blueprint.json` nem peça ao usuário para rodar comandos. Leia `vendor/blueprint/laravel-ai-blueprint/AI_SETUP.md`, `.claude/skills/architect/SKILL.md` e `SCHEMA_REFERENCE.md`.

Use a descrição do usuário para escrever o contrato inicial, valide com `php artisan ai:validate`, compile com `php artisan ai:build`, conceda ao usuário um papel autorizado e verifique o painel. Credenciais exigem entrada ou armazenamento seguro. Preserve arquivos existentes e não modifique código gerado.
