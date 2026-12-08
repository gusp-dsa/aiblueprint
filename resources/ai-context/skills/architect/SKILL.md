---
name: architect
description: Converte uma descrição de sistema administrativo no contrato blueprint.json do AI Blueprint.
---

# Architect

Leia SCHEMA_REFERENCE.md. Identifique papéis, entidades, campos, relacionamentos, permissões e indicadores explicitamente pedidos. Produza apenas um objeto JSON válido em `blueprint.json`. Não invente regras de negócio. Use `php artisan ai:validate` para receber erros objetivos; corrija o JSON e só então execute `php artisan ai:build`. Arquivos gerados são propriedade do compilador; regras posteriores pertencem a `app/Domain/`.
