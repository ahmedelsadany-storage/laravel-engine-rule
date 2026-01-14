<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operators\Impl;

use Storageitsolutions\LaravelRuleEngine\Core\Operators\Operator;

class NotContainsOperator implements Operator
{
    public function symbol(): string
    {
        return 'not_contains';
    }

    public function evaluate(mixed $left, mixed $right): bool
    {
        if ($left === null) return false;
        return !str_contains((string)$left, (string)$right);

    }
}
