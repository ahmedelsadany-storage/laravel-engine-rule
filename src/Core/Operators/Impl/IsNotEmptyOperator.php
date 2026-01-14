<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operators\Impl;

use Storageitsolutions\LaravelRuleEngine\Core\Operators\Operator;

class IsNotEmptyOperator implements Operator
{
    public function symbol(): string
    {
        return 'is_not_empty';
    }

    public function evaluate(mixed $left, mixed $right): bool
    {
        return !($left === null || $left === '' || (is_array($left) && count($left)===0));

    }
}
