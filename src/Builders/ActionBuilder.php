<?php

namespace Storageitsolutions\LaravelRuleEngine\Builders;

final class ActionBuilder
{
    public static function callback(string $name, array $params = []): array
    {
        return [
            'type' => 'callback',
            'name' => $name,
            'params' => $params,
        ];
    }
}
