<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operands;

interface FieldTypeProviderInterface
{
    /**
     * Return field type hint based on model casts and timestamps.
     * @return string|null text|number|boolean|date|datetime|array|json
     */
    public function typeOf(string $modelClass, string $field): ?string;
}
