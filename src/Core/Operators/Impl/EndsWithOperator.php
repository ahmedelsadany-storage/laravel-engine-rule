<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operators\Impl;

use Storageitsolutions\LaravelRuleEngine\Core\Operators\Operator;

class EndsWithOperator implements Operator
{
    public function symbol(): string
    {
        return 'ends_with';
    }

    public function evaluate(mixed $left, mixed $right): bool
    {
        if ($left === null) return false;
        return str_ends_with((string)$left, (string)$right);

    }
}
