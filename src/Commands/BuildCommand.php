<?php

namespace AiBlueprint\Commands;

use AiBlueprint\Generators\BlueprintCompiler;
use AiBlueprint\Schema\BlueprintParser;
use AiBlueprint\Schema\BlueprintValidator;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

final class BuildCommand extends Command
{
    protected $signature = 'ai:build {--file= : Caminho do blueprint.json} {--admin-email= : Email de usuário existente} {--admin-role= : Papel concedido ao usuário}';
    protected $description = 'Compila o blueprint, executa migrations e sincroniza permissões';

    public function handle(BlueprintParser $parser, BlueprintValidator $validator, BlueprintCompiler $compiler): int
    {
        try {
            $path = $this->option('file') ?: config('ai-blueprint.blueprint');
            $data = $parser->parse($path);
            $errors = $validator->validate($data);
            if ($errors) {
                foreach ($errors as $error) $this->error($error);
                return self::FAILURE;
            }
            if (! is_file(app_path('Providers/Filament/AiBlueprintPanelProvider.php'))) throw new RuntimeException('Execute php artisan ai:install antes de compilar.');
            if (! is_file(config_path('permission.php'))) throw new RuntimeException('Configuração Spatie ausente; execute ai:install.');
            $email = $this->option('admin-email');
            $role = $this->option('admin-role');
            if (($email && ! $role) || ($role && ! $email)) throw new RuntimeException('Informe --admin-email e --admin-role juntos.');
            if ($role && ! in_array($role, $data['roles'], true)) throw new RuntimeException('O papel administrativo não existe no blueprint.');
            if ($email && ! User::query()->where('email', $email)->exists()) throw new RuntimeException('O usuário administrativo ainda não existe.');

            $files = $compiler->compile($data);
            $written = $compiler->write($files, base_path(), config('ai-blueprint.manifest'), hash_file('sha256', $path));
            if (Artisan::call('migrate', ['--force' => true]) !== 0) throw new RuntimeException('Migration falhou: ' . Artisan::output());
            if (Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\BlueprintPermissionsSeeder', '--force' => true]) !== 0) throw new RuntimeException('Sincronização de permissões falhou: ' . Artisan::output());
            if ($email) User::query()->where('email', $email)->firstOrFail()->assignRole($role);
            $this->info($written ? 'Aplicação compilada e banco atualizado.' : 'Blueprint já compilado; banco e permissões sincronizados.');
            return self::SUCCESS;
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }
    }
}
