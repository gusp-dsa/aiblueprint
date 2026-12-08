# Contrato blueprint.json

Raiz: `app`, `roles`, `entities`. Chaves adicionais são rejeitadas.

- `app`: `name` texto, `color` hexadecimal `#RRGGBB`, `locale` como `pt_BR` ou `en`.
- `roles`: lista não vazia de identificadores únicos `^[a-z][a-z0-9_]*$`.
- `entities`: objeto de entidades em PascalCase. Cada entidade exige `icon`, `fields`, `permissions`; `widgets` é opcional.
- `icon`: Heroicon outline como `heroicon-o-cube`.
- `fields`: objeto `nome_do_campo: "tipo:modificadores"`. Tipos: `string`, `text`, `integer`, `bigInteger`, `boolean`, `date`, `datetime`, `decimal:P,S`, `money` (equivale a decimal 10,2), `belongsTo:Entidade`. Modificadores opcionais `required` e `unique`, nessa ordem ou inversa. Sem `required`, a coluna aceita null. `text:unique` e `belongsTo:unique` não são aceitos.
- Para `belongsTo:Cliente`, o campo deve chamar `cliente_id` e a entidade `Cliente` deve existir. A chave estrangeira restringe exclusão do registro referenciado.
- `permissions`: objeto por papel. Valor `"*"` ou lista não vazia e sem duplicatas dentre `view`, `create`, `update`, `delete`. Papel omitido não recebe acesso.
- `widgets`: lista de `count` ou `sum:nome_campo`, onde o campo deve ser numérico. Os indicadores só aparecem para quem tem permissão `view`.

Exemplo:

```json
{
  "app": {"name": "Vendas", "color": "#2563eb", "locale": "pt_BR"},
  "roles": ["admin", "operador"],
  "entities": {
    "Cliente": {
      "icon": "heroicon-o-user-group",
      "fields": {"nome": "string:required", "email": "string:required:unique"},
      "permissions": {"admin": "*", "operador": ["view", "create"]},
      "widgets": ["count"]
    },
    "Pedido": {
      "icon": "heroicon-o-shopping-cart",
      "fields": {"cliente_id": "belongsTo:Cliente:required", "valor_total": "money:required", "criado_em": "date"},
      "permissions": {"admin": "*", "operador": ["view", "create", "update"]},
      "widgets": ["count", "sum:valor_total"]
    }
  }
}
```

O compilador cria a estrutura inicial uma única vez. Repetir o mesmo blueprint sincroniza banco e permissões. Alterar o contrato ou arquivos gerados depois da primeira compilação é bloqueado para evitar migrações destrutivas e perda de mudanças.
