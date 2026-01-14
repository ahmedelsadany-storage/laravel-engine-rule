<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operators\Impl;

use Storageitsolutions\LaravelRuleEngine\Core\Operators\Operator;

class StartsWithOperator implements Operator
{
    public function symbol(): string
    {
        return 'starts_with';
    }

    public function evaluate(mixed $left, mixed $right): bool
    {
        if ($left === null) return false;
        return str_starts_with((string)$left, (string)$right);

    }
}
