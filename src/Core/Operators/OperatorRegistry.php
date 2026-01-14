<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operators;

use Storageitsolutions\LaravelRuleEngine\Core\Operands\Value;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class OperatorRegistry
{
    /** @var array<string,OperatorInterface> */
    private array $ops = [];

    public function __construct(OperatorInterface ...$ops)
    {
        foreach ($ops as $op) {
            $this->ops[$op->symbol()] = $op;
        }
    }

    public function all(): array
    {
        $out = [];

        foreach ($this->ops as $sym => $op) {
            $out[$sym] = [
                'label' => $op->label(),
                'accepts' => $op->accepts(),
            ];
        }

        // allow config override/extension for UI metadata (optional)
        $cfg = (array) config('rule-engine.operators', []);
        foreach ($cfg as $sym => $meta) {
            $out[$sym] = array_merge($out[$sym] ?? [], (array)$meta);
        }

        return $out;
    }

    public function exists(string $op): bool
    {
        return isset($this->ops[$op]) || array_key_exists($op, $this->all());
    }

    public function get(string $op): ?array
    {
        $all = $this->all();
        return $all[$op] ?? null;
    }

    public function evaluate(string $op, Value $left, Value $right, RuleContext $ctx): bool
    {
        if (!isset($this->ops[$op])) {
            throw new \InvalidArgumentException("Unknown comparison operator: {$op}");
        }
        return $this->ops[$op]->evaluate($left, $right, $ctx);
    }
}
