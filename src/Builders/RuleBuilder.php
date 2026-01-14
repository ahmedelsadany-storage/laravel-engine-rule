<?php

namespace Storageitsolutions\LaravelRuleEngine\Builders;

use Storageitsolutions\LaravelRuleEngine\Core\RuleValidator;
use Storageitsolutions\LaravelRuleEngine\Core\Triggers\TriggerRegistry;
use Storageitsolutions\LaravelRuleEngine\Models\Rule;

final class RuleBuilder
{
    private array $conditions = [];
    private array $actions = [];
    private array $attrs = [];

    public static function make(string $name): self
    {
        $b = new self();
        $b->attrs['name'] = $name;
        $b->attrs['priority'] = 100;
        $b->attrs['stop_on_match'] = false;
        $b->attrs['is_active'] = true;
        return $b;
    }

    public function on(string $modelClass, string $event): self
    {
        $this->attrs['model'] = $modelClass;
        $this->attrs['event'] = $event;
        return $this;
    }

    public function onTrigger(string $triggerKey): self
    {
        $this->attrs['trigger_key'] = $triggerKey;

        /** @var TriggerRegistry $triggers */
        $triggers = app(TriggerRegistry::class);

        // Backfill model/event for storage (we keep DB columns non-null for compatibility)
        $t = $triggers->get($triggerKey);
        if ($t) {
            $primary = $triggers->primarySource($triggerKey);
            if ($primary) {
                $this->attrs['model'] = $primary['model'];
                $this->attrs['event'] = $primary['event'];
            }
        }

        return $this;
    }

    public function priority(int $priority): self
    {
        $this->attrs['priority'] = $priority;
        return $this;
    }

    public function stopOnMatch(bool $stop = true): self
    {
        $this->attrs['stop_on_match'] = $stop;
        return $this;
    }

    public function active(bool $active = true): self
    {
        $this->attrs['is_active'] = $active;
        return $this;
    }

    public function conditions(array $conditions): self
    {
        $this->conditions = $conditions;
        return $this;
    }

    public function actions(array ...$actions): self
    {
        $this->actions = $actions;
        return $this;
    }

    public function toArray(): array
    {
        return array_merge($this->attrs, [
            'conditions' => $this->conditions,
            'actions' => $this->actions,
        ]);
    }

    public function validateAndSave(): Rule
    {
        /** @var RuleValidator $validator */
        $validator = app(RuleValidator::class);

        $data = $this->toArray();
        $triggerKey = $data['trigger_key'] ?? null;

        $validator->validateOrThrow(
            conditions: $data['conditions'],
            actions: $data['actions'],
            model: (string)($data['model'] ?? ''),
            event: (string)($data['event'] ?? ''),
            triggerKey: is_string($triggerKey) ? $triggerKey : null,
        );

        return Rule::query()->create($data);
    }
}
