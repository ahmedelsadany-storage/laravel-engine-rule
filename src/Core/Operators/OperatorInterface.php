<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operators;

use Storageitsolutions\LaravelRuleEngine\Core\Operands\Value;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

interface OperatorInterface
{
    public function symbol(): string;
    public function label(): string;

    /**
     * Type list for UI/help (not hard enforcement for == value-only).
     * e.g. ['text','number'] or ['array'] for in
     */
    public function accepts(): array;

    public function evaluate(Value $left, Value $right, RuleContext $ctx): bool;
}
