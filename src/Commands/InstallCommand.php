<?php

namespace AiBlueprint\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

final class InstallCommand extends Command
{
    protected $signature = 'ai:install';
    protected $description = 'Instala o painel, permissões e contexto de IA em um Laravel novo';

    public function handle(): int
    {
        try {
            $userPath = app_path('Models/User.php');
            $providerPath = app_path('Providers/Filament/AiBlueprintPanelProvider.php');
            $registryPath = base_path('bootstrap/providers.php');
            if (file_exists(config_path('ai-blueprint.php'))) throw new RuntimeException('Configuração AI Blueprint já existe; instalação interrompida.');
            if (! is_file($userPath) || ! is_file($registryPath)) throw new RuntimeException('Estrutura padrão de Laravel 12 não encontrada.');
            $user = file_get_contents($userPath);
            $registry = file_get_contents($registryPath);
            if (is_file($providerPath) || str_contains($registry, 'AiBlueprintPanelProvider')) throw new RuntimeException('Painel já existe; instalação interrompida para preservar arquivos.');
            if (! preg_match('/class User extends Authenticatable\s*\{/', $user) || ! str_contains($user, 'namespace App\\Models;') || ! str_ends_with(trim($user), '}') || str_contains($user, 'HasRoles') || str_contains($user, 'FilamentUser') || str_contains($user, 'canAccessPanel')) throw new RuntimeException('User.php customizado; a instalação automática exige o modelo padrão.');
            if (! str_contains($registry, 'return [') || ! str_contains($registry, '];')) throw new RuntimeException('bootstrap/providers.php não reconhecido.');
            $copies = [
                'AGENTS.md' => 'AGENTS.md',
                'CLAUDE.md' => 'CLAUDE.md',
                'PROMPT_WEB.md' => 'PROMPT_WEB.md',
                'skills/architect/SKILL.md' => '.agents/skills/architect/SKILL.md',
                'skills/architect/SCHEMA_REFERENCE.md' => '.agents/skills/architect/SCHEMA_REFERENCE.md',
                'skills/architect/SKILL.md@claude' => '.claude/skills/architect/SKILL.md',
                'skills/architect/SCHEMA_REFERENCE.md@claude' => '.claude/skills/architect/SCHEMA_REFERENCE.md',
            ];
            foreach ($copies as $destination) if (file_exists(base_path($destination))) throw new RuntimeException("Arquivo existente impede instalação: {$destination}");

            if (Artisan::call('vendor:publish', ['--provider' => 'Spatie\\Permission\\PermissionServiceProvider']) !== 0) throw new RuntimeException('Falha ao publicar Spatie Permission.');
            if (! is_file(config_path('permission.php'))) throw new RuntimeException('Spatie Permission não publicou a configuração.');
            if (Artisan::call('vendor:publish', ['--tag' => 'ai-blueprint-config']) !== 0) throw new RuntimeException('Falha ao publicar configuração AI Blueprint.');
            if (Artisan::call('filament:install', ['--no-interaction' => true]) !== 0) throw new RuntimeException('Falha na instalação de assets Filament.');

            $user = preg_replace_callback('/class User extends Authenticatable\s*\{/', static fn () => "class User extends Authenticatable implements \\Filament\\Models\\Contracts\\FilamentUser\n{\n    use \\Spatie\\Permission\\Traits\\HasRoles;", $user, 1);
            $pos = strrpos($user, '}');
            $method = "\n    public function canAccessPanel(\\Filament\\Panel \$panel): bool\n    {\n        return \$this->getAllPermissions()->contains(fn (\$permission) => str_ends_with(\$permission->name, '.view'));\n    }\n";
            $user = substr_replace($user, $method, $pos, 0);
            $provider = file_get_contents(__DIR__ . '/../../stubs/panel-provider.stub');
            if (! is_dir(dirname($providerPath))) mkdir(dirname($providerPath), 0775, true);
            file_put_contents($providerPath, $provider);
            file_put_contents($userPath, $user);
            file_put_contents($registryPath, preg_replace_callback('/\];\s*$/', static fn () => "    App\\Providers\\Filament\\AiBlueprintPanelProvider::class,\n];\n", $registry, 1));
            foreach ($copies as $source => $destination) {
                $source = str_replace('@claude', '', $source);
                $path = base_path($destination);
                if (! is_dir(dirname($path))) mkdir(dirname($path), 0775, true);
                if (! copy(__DIR__ . '/../../resources/ai-context/' . $source, $path)) throw new RuntimeException("Falha ao copiar contexto: {$destination}");
            }
            if (! is_dir(app_path('Domain')) && ! mkdir(app_path('Domain'), 0775, true)) throw new RuntimeException('Falha ao criar app/Domain.');
            $this->info('Instalação concluída. Crie blueprint.json e execute ai:validate.');
            return self::SUCCESS;
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }
    }
}
