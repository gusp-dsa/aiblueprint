<?php

namespace AiBlueprint\Generators;

use AiBlueprint\Schema\FieldTypeMapper;
use Illuminate\Support\Str;
use RuntimeException;

final class BlueprintCompiler
{
    public function __construct(private readonly FieldTypeMapper $types) {}

    public function compile(array $blueprint): array
    {
        $files = [];
        $tables = [];
        $foreign = [];
        $drops = [];
        $widgets = [];

        foreach ($blueprint['entities'] as $name => $entity) {
            $table = Str::snake(Str::pluralStudly($name));
            $tables[] = $this->table($table, $entity['fields']);
            $drops[] = "        Schema::dropIfExists('{$table}');";
            foreach ($entity['fields'] as $field => $definition) {
                $type = $this->types->parse($definition);
                if ($type['type'] === 'belongsTo') {
                    $target = Str::snake(Str::pluralStudly($type['target']));
                    $foreign[] = "        Schema::table('{$table}', function (Blueprint \$table): void { \$table->foreign('{$field}')->references('id')->on('{$target}')->restrictOnDelete(); });";
                }
            }
            $files["app/Models/{$name}.php"] = $this->model($name, $table, $entity['fields']);
            $files["app/Policies/{$name}Policy.php"] = $this->policy($name);
            $files["app/Filament/Resources/{$name}Resource.php"] = $this->resource($name, $entity, $blueprint['entities']);
            foreach (['List', 'Create', 'Edit'] as $page) {
                $files["app/Filament/Resources/{$name}Resource/Pages/{$page}" . Str::pluralStudly($name) . '.php'] = $this->page($name, $page);
            }
            if (! empty($entity['widgets'])) $widgets[] = $this->widget($name, $entity['widgets']);
        }

        $migration = $this->stub('migration.stub');
        $dropForeign = [];
        foreach ($blueprint['entities'] as $name => $entity) {
            $table = Str::snake(Str::pluralStudly($name));
            foreach ($entity['fields'] as $field => $definition) {
                if ($this->types->parse($definition)['type'] === 'belongsTo') {
                    $dropForeign[] = "        Schema::table('{$table}', function (Blueprint \$table): void { \$table->dropForeign(['{$field}']); });";
                }
            }
        }
        $files['database/migrations/2026_01_01_000000_create_ai_blueprint_tables.php'] = strtr($migration, [
            '{{TABLES}}' => implode("\n\n", $tables),
            '{{FOREIGN}}' => implode("\n", $foreign),
            '{{DROP_FOREIGN}}' => implode("\n", $dropForeign),
            '{{DROPS}}' => implode("\n", array_reverse($drops)),
        ]) . "\n";
        $files['database/seeders/BlueprintPermissionsSeeder.php'] = $this->seeder($blueprint);
        $files['config/ai-blueprint-app.php'] = "<?php\n\nreturn " . var_export($blueprint['app'], true) . ";\n";
        if ($widgets) $files['app/Filament/Widgets/BlueprintStats.php'] = $this->stats($widgets);

        return $files;
    }

    public function write(array $files, string $root, string $manifest, string $hash): bool
    {
        if (is_file($manifest)) {
            $previous = json_decode(file_get_contents($manifest), true);
            if (($previous['hash'] ?? null) === $hash && $this->matches($files, $root)) return false;
            throw new RuntimeException('Blueprint ou arquivos gerados mudaram após a compilação. Nenhum arquivo foi sobrescrito.');
        }
        foreach ($files as $relative => $_) {
            if (file_exists($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative))) {
                throw new RuntimeException("Arquivo existente impede compilação: {$relative}");
            }
        }
        foreach ($files as $relative => $content) {
            $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            if (! is_dir(dirname($path)) && ! mkdir(dirname($path), 0775, true) && ! is_dir(dirname($path))) throw new RuntimeException("Falha ao criar pasta: {$relative}");
            if (file_put_contents($path, $content) === false) throw new RuntimeException("Falha ao escrever: {$relative}");
        }
        file_put_contents($manifest, json_encode(['hash' => $hash, 'files' => array_keys($files)], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
        return true;
    }

    private function stub(string $name): string
    {
        $path = __DIR__ . '/../../stubs/' . $name;
        $content = file_get_contents($path);
        if ($content === false) throw new RuntimeException("Stub ausente: {$name}");
        return rtrim($content, "\r\n");
    }

    private function matches(array $files, string $root): bool
    {
        foreach ($files as $relative => $content) {
            $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            if (! is_file($path) || file_get_contents($path) !== $content) return false;
        }
        return true;
    }

    private function table(string $name, array $fields): string
    {
        $lines = ["        Schema::create('{$name}', function (Blueprint \$table): void {", '            $table->id();'];
        foreach ($fields as $field => $definition) {
            $type = $this->types->parse($definition);
            $method = match ($type['type']) {
                'belongsTo' => 'foreignId', 'money' => 'decimal', default => $type['type'],
            };
            $args = "'{$field}'";
            if ($method === 'decimal') $args .= ", {$type['precision']}, {$type['scale']}";
            $line = "            \$table->{$method}({$args})";
            if (! $type['required']) $line .= '->nullable()';
            if ($type['unique']) $line .= '->unique()';
            $lines[] = $line . ';';
        }
        $lines[] = '            $table->timestamps();';
        $lines[] = '        });';
        return implode("\n", $lines);
    }

    private function model(string $name, string $table, array $fields): string
    {
        $fillable = [];
        $casts = [];
        $relations = [];
        foreach ($fields as $field => $definition) {
            $type = $this->types->parse($definition);
            $fillable[] = "'{$field}'";
            $cast = match ($type['type']) {
                'integer', 'bigInteger' => 'integer', 'boolean' => 'boolean', 'date' => 'date', 'datetime' => 'datetime', 'decimal', 'money' => 'decimal:' . $type['scale'], default => null,
            };
            if ($cast) $casts[] = "            '{$field}' => '{$cast}',";
            if ($type['type'] === 'belongsTo') {
                $relation = Str::camel($type['target']);
                $relations[] = "    public function {$relation}(): BelongsTo\n    {\n        return \$this->belongsTo({$type['target']}::class, '{$field}');\n    }";
            }
        }
        $template = $this->stub('model.stub');
        return strtr($template, ['{{NAME}}' => $name, '{{TABLE}}' => $table, '{{FILLABLE}}' => implode(', ', $fillable), '{{CASTS}}' => implode("\n", $casts), '{{RELATIONS}}' => implode("\n\n", $relations)]) . "\n";
    }

    private function policy(string $name): string
    {
        $template = $this->stub('policy.stub');
        return strtr($template, ['{{NAME}}' => $name, '{{KEY}}' => Str::snake($name)]) . "\n";
    }

    private function resource(string $name, array $entity, array $entities): string
    {
        $forms = [];
        $columns = [];
        $filters = [];
        foreach ($entity['fields'] as $field => $definition) {
            $type = $this->types->parse($definition);
            if ($type['type'] === 'belongsTo') {
                $relation = Str::camel($type['target']);
                $label = 'id';
                foreach ($entities[$type['target']]['fields'] as $candidate => $candidateDefinition) {
                    if ($this->types->parse($candidateDefinition)['type'] === 'string') { $label = $candidate; break; }
                }
                $forms[] = "                Select::make('{$field}')->relationship('{$relation}', '{$label}')->preload()" . ($label !== 'id' ? '->searchable()' : '') . ($type['required'] ? '->required()' : '') . ',';
                $columns[] = "                TextColumn::make('{$relation}.{$label}')->sortable(),";
                $filters[] = "                SelectFilter::make('{$field}')->relationship('{$relation}', '{$label}'),";
                continue;
            }
            $component = match ($type['type']) { 'text' => 'Textarea', 'boolean' => 'Toggle', 'date' => 'DatePicker', 'datetime' => 'DateTimePicker', default => 'TextInput' };
            $line = "                {$component}::make('{$field}')";
            if (in_array($type['type'], ['integer', 'bigInteger', 'decimal', 'money'], true)) $line .= '->numeric()';
            if (in_array($type['type'], ['integer', 'bigInteger'], true)) $line .= "->rule('integer')";
            if (in_array($type['type'], ['decimal', 'money'], true)) $line .= "->rule('decimal:0,{$type['scale']}')";
            if ($type['type'] === 'string') $line .= '->maxLength(255)';
            if ($type['required'] && $type['type'] !== 'boolean') $line .= '->required()';
            if ($type['unique']) $line .= '->unique(ignoreRecord: true)';
            $forms[] = $line . ',';
            $columns[] = "                TextColumn::make('{$field}')->sortable()" . (in_array($type['type'], ['string', 'text'], true) ? '->searchable()' : '') . ',';
            if ($type['type'] === 'boolean') $filters[] = "                TernaryFilter::make('{$field}'),";
        }
        $template = $this->stub('filament-resource.stub');
        return strtr($template, ['{{NAME}}' => $name, '{{PLURAL}}' => Str::pluralStudly($name), '{{ICON}}' => $entity['icon'], '{{FORMS}}' => implode("\n", $forms), '{{COLUMNS}}' => implode("\n", $columns), '{{FILTERS}}' => implode("\n", $filters)]) . "\n";
    }

    private function page(string $name, string $kind): string
    {
        $class = $kind . Str::pluralStudly($name);
        $parent = $kind === 'List' ? 'ListRecords' : ($kind === 'Create' ? 'CreateRecord' : 'EditRecord');
        $action = $kind === 'List' ? "\n    protected function getHeaderActions(): array\n    {\n        return [\\Filament\\Actions\\CreateAction::make()];\n    }\n" : '';
        $template = $this->stub('resource-page.stub');
        return strtr($template, ['{{NAME}}' => $name, '{{PARENT}}' => $parent, '{{CLASS}}' => $class, '{{ACTION}}' => $action]) . "\n";
    }

    private function seeder(array $blueprint): string
    {
        $grants = [];
        foreach ($blueprint['roles'] as $role) {
            $permissions = [];
            foreach ($blueprint['entities'] as $name => $entity) {
                $actions = $entity['permissions'][$role] ?? [];
                foreach ($actions === '*' ? ['view', 'create', 'update', 'delete'] : $actions as $action) $permissions[] = Str::snake($name) . '.' . $action;
            }
            $grants[$role] = array_values(array_unique($permissions));
        }
        $all = [];
        foreach (array_keys($blueprint['entities']) as $name) foreach (['view', 'create', 'update', 'delete'] as $action) $all[] = Str::snake($name) . '.' . $action;
        $template = $this->stub('seeder.stub');
        return strtr($template, ['{{ALL}}' => var_export($all, true), '{{GRANTS}}' => var_export($grants, true)]) . "\n";
    }

    private function widget(string $name, array $widgets): array
    {
        $stats = [];
        foreach ($widgets as $widget) {
            if ($widget === 'count') $stats[] = "            Stat::make('{$name}: total', {$name}::query()->count());";
            else {
                $field = substr($widget, 4);
                $stats[] = "            Stat::make('{$name}: {$field}', {$name}::query()->sum('{$field}'));";
            }
        }
        return ['name' => $name, 'stats' => $stats];
    }

    private function stats(array $widgets): string
    {
        $imports = [];
        $stats = [];
        $checks = [];
        foreach ($widgets as $widget) {
            $imports[] = "use App\\Models\\{$widget['name']};";
            $checks[] = "auth()->user()?->can('" . Str::snake($widget['name']) . ".view')";
            foreach ($widget['stats'] as $line) $stats[] = "        if (auth()->user()?->can('" . Str::snake($widget['name']) . ".view')) {\n{$line}\n        }";
        }
        $template = $this->stub('stats-widget.stub');
        $stats = array_map(static fn (string $block): string => str_replace('            Stat::make', '            $stats[] = Stat::make', $block), $stats);
        return strtr($template, ['{{IMPORTS}}' => implode("\n", $imports), '{{CHECKS}}' => implode(' || ', $checks), '{{STATS}}' => implode("\n", $stats)]) . "\n";
    }
}
