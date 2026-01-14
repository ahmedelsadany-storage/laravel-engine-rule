<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operators;

class OperatorAliases
{
    public static function all(): array
    {
        return [
            'equals' => '==',
            'not_equals' => '!=',
            'contains' => 'contains',
            'not_contains' => 'not_contains',
            'greater_than' => '>',
            'less_than' => '<',
            'greater_than_or_equal' => '>=',
            'less_than_or_equal' => '<=',
            'is_empty' => 'is_empty',
            'is_not_empty' => 'is_not_empty',
            'in' => 'in',
            'not_in' => 'not in',
            'starts_with' => 'starts_with',
            'ends_with' => 'ends_with',
        ];
    }

    public static function apiList(): array
    {
        return array_keys(self::all());
    }

    public static function toInternal(string $apiOp): string
    {
        return self::all()[$apiOp] ?? $apiOp;
    }
}
