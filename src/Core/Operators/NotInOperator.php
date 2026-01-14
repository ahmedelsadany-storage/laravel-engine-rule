<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operators;

use Storageitsolutions\LaravelRuleEngine\Core\Operands\Value;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class NotInOperator implements OperatorInterface
{
    public function __construct(private readonly InOperator $in) {}

    public function symbol(): string { return 'not in'; }
    public function label(): string { return 'Not in'; }
    public function accepts(): array { return $this->in->accepts(); }

    public function evaluate(Value $left, Value $right, RuleContext $ctx): bool
    {
        return !$this->in->evaluate($left, $right, $ctx);
    }
}
