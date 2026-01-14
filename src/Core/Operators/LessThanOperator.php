<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operators;

use Storageitsolutions\LaravelRuleEngine\Core\Operands\Value;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class LessThanOperator implements OperatorInterface
{
    use ValueNormalization;

    public function symbol(): string { return '<'; }
    public function label(): string { return 'Less than'; }
    public function accepts(): array { return ['number','date','datetime']; }

    public function evaluate(Value $left, Value $right, RuleContext $ctx): bool
    {
        if ($this->isDateLike($left) && $this->isDateLike($right)) return $left->value->lessThan($right->value);
        if ($this->isNumeric($left) && $this->isNumeric($right)) return $this->toNumeric($left) < $this->toNumeric($right);
        return false;
    }
}
