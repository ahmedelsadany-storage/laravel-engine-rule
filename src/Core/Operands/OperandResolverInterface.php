<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operands;

use Storageitsolutions\LaravelRuleEngine\RuleContext;

interface OperandResolverInterface
{
    public function supports(string $type): bool;

    /**
     * @param array $operand e.g. ['type'=>'field','path'=>'after.shipper_city']
     */
    public function resolve(RuleContext $ctx, array $operand): Value;
}
