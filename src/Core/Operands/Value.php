<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operands;

final class Value
{
    public function __construct(
        public readonly mixed $value,
        public readonly string $type, // text|number|boolean|date|datetime|array|json|null
    ) {}
}
