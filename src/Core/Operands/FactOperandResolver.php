<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operands;

use Storageitsolutions\LaravelRuleEngine\Registries\FactRegistry;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class FactOperandResolver implements OperandResolverInterface
{
    public function __construct(
        private readonly FactRegistry $facts,
        private readonly ValueCaster $caster,
    ) {}

    public function supports(string $type): bool { return $type === 'fact'; }

    public function resolve(RuleContext $ctx, array $operand): Value
    {
        $name = (string)($operand['name'] ?? '');
        $params = (array)($operand['params'] ?? []);

        $raw = $this->facts->call($name, $ctx, $params);
        $hint = $this->facts->typeOf($name);

        return $this->caster->cast($raw, $hint);
    }
}
