<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operators;

use Storageitsolutions\LaravelRuleEngine\Core\Operands\Value;

trait ValueNormalization
{
    private function isNumeric(Value $v): bool
    {
        return $v->type === 'number' || (is_string($v->value) && is_numeric($v->value));
    }

    private function toNumeric(Value $v): float|int
    {
        if (is_int($v->value) || is_float($v->value)) return $v->value;
        if (is_string($v->value) && is_numeric($v->value)) return 0 + $v->value;
        return 0;
    }

    private function isDateLike(Value $v): bool
    {
        return in_array($v->type, ['date','datetime'], true);
    }
}
