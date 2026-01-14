<?php

namespace Storageitsolutions\LaravelRuleEngine\Builders;

final class ConditionBuilder
{
    public static function and(array ...$rules): array
    {
        return ['operator' => 'AND', 'rules' => $rules];
    }

    public static function or(array ...$rules): array
    {
        return ['operator' => 'OR', 'rules' => $rules];
    }

    public static function cmp(array $left, string $op, array $right): array
    {
        return [
            'left' => $left,
            'op' => $op,
            'right' => $right,
        ];
    }

    public static function changed(string $path): array
    {
        return ['type' => 'changed', 'path' => $path];
    }

    // operands
    public static function field(string $path): array
    {
        return ['type' => 'field', 'path' => $path];
    }

    public static function literal(mixed $value): array
    {
        return ['type' => 'literal', 'value' => $value];
    }

    public static function callback(string $name, array $params = []): array
    {
        return ['type' => 'callback', 'name' => $name, 'params' => $params];
    }

    public static function api(string $source, string $path, ?string $select = null, int $ttl = 60): array
    {
        $op = ['type' => 'api', 'source' => $source, 'path' => $path, 'ttl' => $ttl];
        if ($select) $op['select'] = $select;
        return $op;
    }

    public static function fact(string $name, array $params = []): array
    {
        return ['type' => 'fact', 'name' => $name, 'params' => $params];
    }
}
