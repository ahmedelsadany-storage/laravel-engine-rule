<?php

namespace Storageitsolutions\LaravelRuleEngine;

final class RuleContext
{
    public ?string $triggerKey = null;

    /** @var array<string,mixed> */
    public array $entities = [];

    public function __construct(
        public readonly string $event,      // created|updated|deleted|export|...
        public readonly string $modelType,  // FQCN
        public readonly object $model,      // Eloquent model instance (source model)
        public readonly ?array $before = null,
        public readonly ?array $after = null,
        array $meta = [],
        ?string $triggerKey = null,
        array $entities = [],
    ) {
        $this->meta = $meta;
        $this->triggerKey = $triggerKey;
        $this->entities = $entities ?: ['model' => $model];
    }

    public array $meta = [];

    public function entity(string $key = 'model'): mixed
    {
        return $this->entities[$key] ?? null;
    }
}
