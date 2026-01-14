<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operands;

use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class LiteralOperandResolver implements OperandResolverInterface
{
    public function __construct(private readonly ValueCaster $caster) {}

    public function supports(string $type): bool { return $type === 'literal'; }

    public function resolve(RuleContext $ctx, array $operand): Value
    {
        $raw = $operand['value'] ?? null;
        return $this->caster->cast($raw, null);
    }
}
