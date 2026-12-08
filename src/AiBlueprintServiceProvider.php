<?php

namespace AiBlueprint;

use AiBlueprint\Commands\BuildCommand;
use AiBlueprint\Commands\InstallCommand;
use AiBlueprint\Commands\ValidateCommand;
use Illuminate\Support\ServiceProvider;

final class AiBlueprintServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/ai-blueprint.php', 'ai-blueprint');
    }

    public function boot(): void
    {
        if (is_file(config_path('ai-blueprint-app.php'))) {
            config(['app.name' => config('ai-blueprint-app.name'), 'app.locale' => config('ai-blueprint-app.locale')]);
        }
        $this->publishes([
            __DIR__ . '/../config/ai-blueprint.php' => config_path('ai-blueprint.php'),
        ], 'ai-blueprint-config');

        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class, ValidateCommand::class, BuildCommand::class]);
        }
    }
}
