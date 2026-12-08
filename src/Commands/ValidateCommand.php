<?php

namespace AiBlueprint\Commands;

use AiBlueprint\Schema\BlueprintParser;
use AiBlueprint\Schema\BlueprintValidator;
use Illuminate\Console\Command;
use RuntimeException;

final class ValidateCommand extends Command
{
    protected $signature = 'ai:validate {--file= : Caminho do blueprint.json}';
    protected $description = 'Valida sintaxe e contrato do blueprint sem gerar arquivos';

    public function handle(BlueprintParser $parser, BlueprintValidator $validator): int
    {
        try {
            $data = $parser->parse($this->option('file') ?: config('ai-blueprint.blueprint'));
            $errors = $validator->validate($data);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }
        foreach ($errors as $error) $this->error($error);
        if ($errors) return self::FAILURE;
        $this->info('Blueprint válido.');
        return self::SUCCESS;
    }
}
