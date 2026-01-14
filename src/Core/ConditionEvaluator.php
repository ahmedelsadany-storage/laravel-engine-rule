<?php

namespace Storageitsolutions\LaravelRuleEngine\Core;

use Storageitsolutions\LaravelRuleEngine\Core\Operands\OperandResolverRegistry;
use Storageitsolutions\LaravelRuleEngine\Core\Operands\PairCoercer;
use Storageitsolutions\LaravelRuleEngine\Core\Operators\OperatorRegistry;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class ConditionEvaluator
{
    public function __construct(
        private readonly OperandResolverRegistry $operands,
        private readonly OperatorRegistry $operators,
        private readonly PairCoercer $coercer,
    ) {}

    public function matches(RuleContext $ctx, array $node): bool
    {
        // Boolean node
        if (isset($node['operator'])) {
            $op = strtoupper((string)$node['operator']);
            $rules = (array)($node['rules'] ?? []);

            return match ($op) {
                'AND' => $this->all($ctx, $rules),
                'OR'  => $this->any($ctx, $rules),
                default => throw new \InvalidArgumentException("Unknown boolean operator: {$op}"),
            };
        }

        // V1 API boolean node: { operator: "and|or", conditions: [...] }
if (isset($node['operator']) && isset($node['conditions']) && !isset($node['rules'])) {
    $op = strtoupper((string)$node['operator']);
    $conds = (array)($node['conditions'] ?? []);
    return match ($op) {
        'AND' => $this->all($ctx, $conds),
        'OR'  => $this->any($ctx, $conds),
        default => throw new \InvalidArgumentException("Unknown boolean operator: {$op}"),
    };
}

// V1 API leaf: { field, conditionOperator, value }
if (isset($node['field']) && isset($node['conditionOperator'])) {
    $field = (string)$node['field'];
    $apiOp = (string)$node['conditionOperator'];
    $op = \Storageitsolutions\LaravelRuleEngine\Core\Operators\OperatorAliases::toInternal($apiOp);
    $left = data_get($ctx->after ?? [], $field);
    $right = $node['value'] ?? null;
    [$left, $right] = $this->coercer->coerce($left, $right);
    return $this->operators->evaluate($op, $left, $right, $ctx);
}

// Special leaf: changed
        if (($node['type'] ?? null) === 'changed') {
            $path = (string)($node['path'] ?? '');
            if (!$ctx->before || !$ctx->after) return false;
            return data_get($ctx->before, $path) !== data_get($ctx->after, $path);
        }

        // Comparison leaf
        $left = $this->operands->resolve($ctx, (array)($node['left'] ?? []));
        $right = $this->operands->resolve($ctx, (array)($node['right'] ?? []));

        [$left, $right] = $this->coercer->coerce($left, $right);

        $op = (string)($node['op'] ?? '');
        return $this->operators->evaluate($op, $left, $right, $ctx);
    }

    private function all(RuleContext $ctx, array $rules): bool
    {
        foreach ($rules as $r) {
            if (!$this->matches($ctx, (array)$r)) return false;
        }
        return true;
    }

    private function any(RuleContext $ctx, array $rules): bool
    {
        foreach ($rules as $r) {
            if ($this->matches($ctx, (array)$r)) return true;
        }
        return false;
    }
}
