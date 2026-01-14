<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operators;

use Storageitsolutions\LaravelRuleEngine\Core\Operands\Value;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class InOperator implements OperatorInterface
{
    use ValueNormalization;

    public function symbol(): string { return 'in'; }
    public function label(): string { return 'In'; }
    public function accepts(): array { return ['array']; }

    public function evaluate(Value $left, Value $right, RuleContext $ctx): bool
    {
        $arr = is_array($right->value) ? $right->value : (array)$right->value;

        // Numeric matching: if both numeric-ish, compare numeric
        if ($this->isNumeric($left)) {
            $ln = $this->toNumeric($left);
            foreach ($arr as $item) {
                if (is_numeric($item) && (0 + $item) == $ln) return true;
            }
            return false;
        }

        // Date matching: compare by instant if array contains date strings or DateTime
        if ($this->isDateLike($left)) {
            foreach ($arr as $item) {
                try {
                    $iv = new Value($item, is_array($item) ? 'array' : 'text');
                    // if item is DateTimeInterface, treat as datetime
                    if ($item instanceof \DateTimeInterface) $iv = new Value($item, 'datetime');
                    // allow string parse
                    $cmp = $left->value->equalTo(\Carbon\CarbonImmutable::parse((string)$item));
                    if ($cmp) return true;
                } catch (\Throwable $e) {}
            }
            return false;
        }

        // Default strict membership for scalars
        return in_array($left->value, $arr, true);
    }
}
