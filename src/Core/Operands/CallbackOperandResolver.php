<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operands;

use Storageitsolutions\LaravelRuleEngine\Registries\CallbackRegistry;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class CallbackOperandResolver implements OperandResolverInterface
{
    public function __construct(
        private readonly CallbackRegistry $callbacks,
        private readonly ValueCaster $caster,
    ) {}

    public function supports(string $type): bool { return $type === 'callback'; }

    public function resolve(RuleContext $ctx, array $operand): Value
    {
        $name = (string)($operand['name'] ?? '');
        $params = (array)($operand['params'] ?? []);

        $raw = $this->callbacks->call($name, $ctx, $params);
        return $this->caster->cast($raw, null);
    }
}
