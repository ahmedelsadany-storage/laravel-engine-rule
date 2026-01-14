<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operands;

use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class OperandResolverRegistry
{
    /** @var OperandResolverInterface[] */
    private array $resolvers;

    public function __construct(OperandResolverInterface ...$resolvers)
    {
        $this->resolvers = $resolvers;
    }

    public function resolve(RuleContext $ctx, array $operand): Value
    {
        $type = $operand['type'] ?? null;
        if (!is_string($type) || $type === '') {
            throw new \InvalidArgumentException('operand missing type');
        }

        foreach ($this->resolvers as $r) {
            if ($r->supports($type)) {
                return $r->resolve($ctx, $operand);
            }
        }

        throw new \InvalidArgumentException("No resolver for operand type: {$type}");
    }

    /** @return array<int,string> */
public function supportedTypes(): array
{
    $types = config('rule-engine.operand_types');
    if (is_array($types) && $types) return array_values(array_unique(array_filter($types)));

    // Default set supported by this package
    return ['field','literal','fact','callback','api'];
}

}
