<?php

namespace Storageitsolutions\LaravelRuleEngine\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final class RuleFact
{
    /**
     * @param array<int,string> $models
     * @param array<int,string> $triggers Optional list of trigger keys this fact is intended for (UI filtering)
     * @param string|array<string,string> $label Label as string (backward compatibility) or array with 'en' and 'ar' keys
     */
    public function __construct(
        public string $key,
        public string|array $label = '',
        public string $type = 'text', // text|number|boolean|date|datetime|array|json
        public array $models = [],
        public array $triggers = [],
    ) {}
}
