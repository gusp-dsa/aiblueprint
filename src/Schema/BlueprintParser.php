<?php

namespace AiBlueprint\Schema;

use JsonException;
use RuntimeException;

final class BlueprintParser
{
    public function parse(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException("Blueprint não encontrado ou ilegível: {$path}");
        }

        try {
            $data = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('JSON inválido: ' . $exception->getMessage(), 0, $exception);
        }

        if (! is_array($data) || array_is_list($data)) {
            throw new RuntimeException('A raiz do blueprint deve ser um objeto JSON.');
        }

        return $data;
    }
}
