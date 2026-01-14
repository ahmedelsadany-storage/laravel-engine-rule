<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operators;

use Storageitsolutions\LaravelRuleEngine\Core\Operands\Value;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class NotEqualsOperator implements OperatorInterface
{
    public function __construct(private readonly EqualsOperator $eq) {}

    public function symbol(): string { return '!='; }
    public function label(): string { return 'Not equals'; }

    public function accepts(): array
    {
        return $this->eq->accepts();
    }

    public function evaluate(Value $left, Value $right, RuleContext $ctx): bool
    {
        return !$this->eq->evaluate($left, $right, $ctx);
    }
}
