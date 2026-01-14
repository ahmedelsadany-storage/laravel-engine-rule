<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operators;

use Storageitsolutions\LaravelRuleEngine\Core\Operands\Value;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class EqualsOperator implements OperatorInterface
{
    use ValueNormalization;

    public function symbol(): string { return '=='; }
    public function label(): string { return 'Equals'; }

    public function accepts(): array
    {
        // value-only: accept broadly
        return ['text','number','boolean','date','datetime','array','json'];
    }

    public function evaluate(Value $left, Value $right, RuleContext $ctx): bool
    {
        // nulls
        if ($left->value === null && $right->value === null) return true;
        if ($left->value === null || $right->value === null) return false;

        // date/datetime compare by instant
        if ($this->isDateLike($left) && $this->isDateLike($right)) {
            return $left->value->equalTo($right->value);
        }

        // numeric compare by numeric value
        if ($this->isNumeric($left) && $this->isNumeric($right)) {
            return $this->toNumeric($left) == $this->toNumeric($right);
        }

        // array compare by values (PHP == for arrays ignores order for assoc keys; good for value-only)
        if (is_array($left->value) && is_array($right->value)) {
            return $left->value == $right->value;
        }

        // booleans
        if (is_bool($left->value) && is_bool($right->value)) {
            return $left->value === $right->value;
        }

        // fallback: string compare (value-only, so compare textual representation)
        return (string)$left->value === (string)$right->value;
    }
}
