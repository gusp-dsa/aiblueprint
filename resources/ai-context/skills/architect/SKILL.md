---
name: architect
description: Converte a descrição de um sistema administrativo em blueprint.json, compila e verifica o painel Laravel AI Blueprint.
---

# Architect

Leia `SCHEMA_REFERENCE.md` e `vendor/blueprint/laravel-ai-blueprint/AI_SETUP.md`. Identifique papéis, entidades, campos, relacionamentos, permissões e indicadores explicitamente pedidos. Escreva somente `blueprint.json` para a estrutura inicial; não invente regras de negócio nem escreva migrations, Models, Policies ou Resources.

Execute `php artisan ai:validate` e corrija os erros do JSON. Confirme que banco e usuário administrativo existem, usando um meio seguro para a senha. Execute `php artisan ai:build --admin-email=<email> --admin-role=<papel>` e verifique migrations, rotas e painel. Não declare concluído com base apenas na geração de arquivos. Se faltar uma ferramenta, acesso ou dado indispensável, explique a causa e peça apenas o necessário. Regras específicas posteriores pertencem a `app/Domain/` quando solicitadas.
