<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operands;

final class PairCoercer
{
    public function __construct(private readonly ValueCaster $caster) {}

    /**
     * Coerce date/datetime pairs into CarbonImmutable (only when one side is date/datetime).
     */
    public function coerce(Value $left, Value $right): array
    {
        if (in_array($left->type, ['date','datetime'], true) && $right->type === 'text') {
            try { $right = $this->caster->cast($right->value, $left->type); } catch (\Throwable $e) {}
        }

        if (in_array($right->type, ['date','datetime'], true) && $left->type === 'text') {
            try { $left = $this->caster->cast($left->value, $right->type); } catch (\Throwable $e) {}
        }

        return [$left, $right];
    }
}
