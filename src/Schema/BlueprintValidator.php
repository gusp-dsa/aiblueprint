<?php

namespace AiBlueprint\Schema;

use InvalidArgumentException;
use Illuminate\Support\Str;

final class BlueprintValidator
{
    public function __construct(private readonly FieldTypeMapper $fields) {}

    public function validate(array $data): array
    {
        $errors = [];
        $unknown = array_diff(array_keys($data), ['app', 'roles', 'entities']);
        if ($unknown) $errors[] = 'Chaves desconhecidas na raiz: ' . implode(', ', $unknown);

        $app = $data['app'] ?? null;
        if (! is_array($app) || array_is_list($app)) {
            $errors[] = 'app deve ser um objeto.';
        } else {
            foreach (['name', 'color', 'locale'] as $key) {
                if (! isset($app[$key]) || ! is_string($app[$key]) || trim($app[$key]) === '') $errors[] = "app.{$key} deve ser texto não vazio.";
            }
            if (isset($app['color']) && (! is_string($app['color']) || ! preg_match('/^#[0-9a-fA-F]{6}$/', $app['color']))) $errors[] = 'app.color deve ser uma cor hexadecimal #RRGGBB.';
            if (isset($app['locale']) && (! is_string($app['locale']) || ! preg_match('/^[a-z]{2}(?:_[A-Z]{2})?$/', $app['locale']))) $errors[] = 'app.locale deve ter formato pt_BR ou en.';
            if (array_diff(array_keys($app), ['name', 'color', 'locale'])) $errors[] = 'app contém chaves desconhecidas.';
        }

        $roles = $data['roles'] ?? null;
        if (! is_array($roles) || ! array_is_list($roles) || $roles === [] || count($roles) !== count(array_unique(array_filter($roles, 'is_string')))) {
            $errors[] = 'roles deve ser uma lista não vazia de nomes únicos.';
            $roles = [];
        }
        foreach ($roles as $role) if (! is_string($role) || ! preg_match('/^[a-z][a-z0-9_]*$/', $role)) $errors[] = 'Nome de papel inválido.';

        $entities = $data['entities'] ?? null;
        if (! is_array($entities) || array_is_list($entities) || $entities === []) {
            $errors[] = 'entities deve ser um objeto não vazio.';
            return $errors;
        }

        $tables = [];
        foreach ($entities as $name => $entity) {
            if (! is_string($name) || ! preg_match('/^[A-Z][A-Za-z0-9]*$/', $name) || Str::studly($name) !== $name) $errors[] = "Nome de entidade inválido: {$name}";
            $table = Str::snake(Str::pluralStudly($name));
            if (in_array($table, ['users', 'sessions', 'cache', 'jobs', 'failed_jobs', 'job_batches', 'password_reset_tokens', 'roles', 'permissions', 'model_has_permissions', 'model_has_roles', 'role_has_permissions'], true)) $errors[] = "Tabela reservada pelo Laravel ou Spatie: {$table}";
            if (isset($tables[$table])) $errors[] = "Colisão de tabela: {$table}";
            $tables[$table] = true;
            if (! is_array($entity) || array_is_list($entity)) { $errors[] = "entities.{$name} deve ser um objeto."; continue; }
            if (array_diff(array_keys($entity), ['icon', 'fields', 'permissions', 'widgets'])) $errors[] = "entities.{$name} contém chaves desconhecidas.";
            if (! isset($entity['icon']) || ! is_string($entity['icon']) || ! preg_match('/^heroicon-o-[a-z0-9-]+$/', $entity['icon'])) $errors[] = "entities.{$name}.icon deve ser um Heroicon outline.";
            $fields = $entity['fields'] ?? null;
            if (! is_array($fields) || array_is_list($fields) || $fields === []) { $errors[] = "entities.{$name}.fields deve ser um objeto não vazio."; continue; }
            foreach ($fields as $field => $definition) {
                if (! preg_match('/^[a-z][a-z0-9_]*$/', (string) $field) || in_array($field, ['id', 'created_at', 'updated_at'], true)) $errors[] = "Campo inválido: {$name}.{$field}";
                if (! is_string($definition)) { $errors[] = "Tipo inválido: {$name}.{$field}"; continue; }
                try { $parsed = $this->fields->parse($definition); } catch (InvalidArgumentException $e) { $errors[] = "{$name}.{$field}: " . $e->getMessage(); continue; }
                if ($parsed['type'] === 'belongsTo' && (! isset($entities[$parsed['target']]) || $field !== Str::snake($parsed['target']) . '_id')) $errors[] = "{$name}.{$field}: belongsTo exige entidade existente e nome <entidade>_id.";
                if ($parsed['type'] === 'belongsTo' && $parsed['unique']) $errors[] = "{$name}.{$field}: unique não é suportado em belongsTo.";
            }
            $permissions = $entity['permissions'] ?? null;
            if (! is_array($permissions) || array_is_list($permissions) || $permissions === []) { $errors[] = "entities.{$name}.permissions deve ser um objeto não vazio."; continue; }
            foreach ($permissions as $role => $actions) {
                if (! in_array($role, $roles, true)) $errors[] = "{$name}: papel desconhecido {$role}.";
                if ($actions !== '*' && (! is_array($actions) || ! array_is_list($actions) || $actions === [] || count(array_filter($actions, 'is_string')) !== count($actions) || array_diff($actions, ['view', 'create', 'update', 'delete']) || count($actions) !== count(array_unique($actions)))) $errors[] = "{$name}.permissions.{$role}: use * ou uma lista de view/create/update/delete.";
            }
            if (isset($entity['widgets']) && (! is_array($entity['widgets']) || ! array_is_list($entity['widgets']))) $errors[] = "{$name}.widgets deve ser uma lista.";
            else foreach ($entity['widgets'] ?? [] as $widget) {
                if ($widget !== 'count' && (! is_string($widget) || ! str_starts_with($widget, 'sum:') || ! isset($fields[substr($widget, 4)]) || ! in_array($this->safeType($fields[substr($widget, 4)]), ['integer', 'bigInteger', 'decimal', 'money'], true))) $errors[] = "{$name}: widget inválido.";
            }
        }
        return $errors;
    }

    private function safeType(mixed $definition): ?string
    {
        try { return is_string($definition) ? $this->fields->parse($definition)['type'] : null; } catch (InvalidArgumentException) { return null; }
    }
}
