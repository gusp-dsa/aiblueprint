<?php

namespace AiBlueprint\Schema;

use InvalidArgumentException;

final class FieldTypeMapper
{
    public function parse(string $definition): array
    {
        $parts = explode(':', $definition);
        $type = array_shift($parts);
        $result = ['type' => $type, 'required' => false, 'unique' => false, 'target' => null, 'precision' => null, 'scale' => null];

        if ($type === 'belongsTo') {
            $result['target'] = array_shift($parts);
            if (! is_string($result['target']) || ! preg_match('/^[A-Z][A-Za-z0-9]*$/', $result['target'])) {
                throw new InvalidArgumentException("Entidade de belongsTo inválida: {$definition}");
            }
        } elseif ($type === 'decimal' || $type === 'money') {
            $size = $type === 'money' ? '10,2' : array_shift($parts);
            if (! is_string($size) || ! preg_match('/^(\d{1,2}),(\d{1,2})$/', $size, $matches)) {
                throw new InvalidArgumentException("Precisão decimal inválida: {$definition}");
            }
            $result['precision'] = (int) $matches[1];
            $result['scale'] = (int) $matches[2];
            if ($result['precision'] < 1 || $result['precision'] > 65 || $result['scale'] > 30 || $result['scale'] >= $result['precision']) {
                throw new InvalidArgumentException("Precisão decimal fora do limite: {$definition}");
            }
        } elseif (! in_array($type, ['string', 'text', 'integer', 'bigInteger', 'boolean', 'date', 'datetime'], true)) {
            throw new InvalidArgumentException("Tipo de campo não suportado: {$type}");
        }

        foreach ($parts as $modifier) {
            if (! in_array($modifier, ['required', 'unique'], true) || $result[$modifier]) {
                throw new InvalidArgumentException("Modificador inválido ou duplicado: {$definition}");
            }
            $result[$modifier] = true;
        }

        if ($type === 'text' && $result['unique']) {
            throw new InvalidArgumentException('unique não é suportado em text.');
        }

        return $result;
    }
}
