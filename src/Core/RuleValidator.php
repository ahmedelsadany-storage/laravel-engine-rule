<?php

namespace Storageitsolutions\LaravelRuleEngine\Core;

use ReflectionClass;
use Storageitsolutions\LaravelRuleEngine\Core\Operators\OperatorRegistry;
use Storageitsolutions\LaravelRuleEngine\Core\Triggers\TriggerRegistry;
use Storageitsolutions\LaravelRuleEngine\Registries\FactRegistry;

final class RuleValidator
{
    public function __construct(
        private readonly OperatorRegistry $operators,
        private readonly TriggerRegistry $triggers,
        private readonly FactRegistry $facts,
    ) {}

    public function validateOrThrow(array $conditions, array $actions, ?string $model = null, ?string $event = null, ?string $triggerKey = null): void
    {
        $errors = $this->validate($conditions, $actions, $model, $event, $triggerKey);

        if ($errors) {
            throw new \InvalidArgumentException('Rule validation failed: '.implode('; ', $errors));
        }
    }

    public function validate(array $conditions, array $actions, ?string $model = null, ?string $event = null, ?string $triggerKey = null): array
    {
        $errors = [];

        $errors = array_merge($errors, $this->validateConditionsSchema($conditions));
        $errors = array_merge($errors, $this->validateActionsSchema($actions));
        $errors = array_merge($errors, $this->validateOperatorCompatibility($conditions));
        $errors = array_merge($errors, $this->validateActionsExist($actions));

        // Trigger-based limits (preferred)
        if ($triggerKey) {
            $errors = array_merge($errors, $this->validateTriggerKey($triggerKey));
            $errors = array_merge($errors, $this->validateTriggerLimitsByKey($conditions, $actions, $triggerKey));
        } else {
            // Legacy limits by Model@event (optional)
            $errors = array_merge($errors, $this->validateLegacyTriggerLimits($conditions, $actions, $model, $event));
        }

        return $errors;
    }

    private function validateTriggerKey(string $triggerKey): array
    {
        if (!$this->triggers->exists($triggerKey)) {
            return ["trigger_key unknown: {$triggerKey}"];
        }
        return [];
    }

    private function validateConditionsSchema(array $node, string $path = 'conditions'): array
    {
        $errors = [];

        // Boolean node
        if (isset($node['operator'])) {
            if (!is_string($node['operator'])) $errors[] = "{$path}.operator must be string";
            $rules = $node['rules'] ?? null;
            if (!is_array($rules)) { $errors[] = "{$path}.rules must be array"; return $errors; }
            foreach ($rules as $i => $child) {
                if (!is_array($child)) { $errors[] = "{$path}.rules.{$i} must be object"; continue; }
                $errors = array_merge($errors, $this->validateConditionsSchema($child, "{$path}.rules.{$i}"));
            }
            return $errors;
        }

        // changed leaf
        if (($node['type'] ?? null) === 'changed') {
            if (!is_string($node['path'] ?? null)) $errors[] = "{$path}.path must be string";
            return $errors;
        }

        // Comparison leaf
        if (!is_string($node['op'] ?? null)) $errors[] = "{$path}.op must be string";
        if (!is_array($node['left'] ?? null)) $errors[] = "{$path}.left must be object";
        if (!is_array($node['right'] ?? null)) $errors[] = "{$path}.right must be object";

        foreach (['left','right'] as $side) {
            $operand = (array)($node[$side] ?? []);
            if (!is_string($operand['type'] ?? null)) $errors[] = "{$path}.{$side}.type must be string";

            if (($operand['type'] ?? null) === 'field' && !is_string($operand['path'] ?? null)) {
                $errors[] = "{$path}.{$side}.path must be string";
            }

            if (($operand['type'] ?? null) === 'fact' && !is_string($operand['name'] ?? null)) {
                $errors[] = "{$path}.{$side}.name must be string";
            }

            if (($operand['type'] ?? null) === 'callback' && !is_string($operand['name'] ?? null)) {
                $errors[] = "{$path}.{$side}.name must be string";
            }
        }

        return $errors;
    }

    private function validateActionsSchema(array $actions): array
    {
        $errors = [];
        foreach ($actions as $i => $a) {
            if (!is_array($a)) { $errors[] = "actions.{$i} must be object"; continue; }
            if (!is_string($a['type'] ?? null)) $errors[] = "actions.{$i}.type must be string";
            if (!is_string($a['name'] ?? null)) $errors[] = "actions.{$i}.name must be string";
            if (isset($a['params']) && !is_array($a['params'])) $errors[] = "actions.{$i}.params must be object";
            if (isset($a['entity']) && !is_string($a['entity'])) $errors[] = "actions.{$i}.entity must be string";
        }
        return $errors;
    }

    private function validateOperatorCompatibility(array $node, string $path = 'conditions'): array
    {
        $errors = [];

        if (isset($node['operator'])) {
            foreach ((array)($node['rules'] ?? []) as $i => $child) {
                if (is_array($child)) {
                    $errors = array_merge($errors, $this->validateOperatorCompatibility($child, "{$path}.rules.{$i}"));
                }
            }
            return $errors;
        }

        if (($node['type'] ?? null) === 'changed') return $errors;

        $op = (string)($node['op'] ?? '');
        if ($op === '') return $errors;

        if (!$this->operators->exists($op)) {
            $errors[] = "{$path}.op unknown operator: {$op}";
            return $errors;
        }

        // For IN/NOT IN, right literal should be array when right.type=literal (UI can still supply callback/api/fact)
        $right = (array)($node['right'] ?? []);
        if (in_array($op, ['in','not in'], true) && ($right['type'] ?? null) === 'literal') {
            if (!is_array($right['value'] ?? null)) {
                $errors[] = "{$path}.right.value must be array for '{$op}'";
            }
        }

        return $errors;
    }

    private function validateActionsExist(array $actions): array
    {
        $errors = [];
        $actionsClass = config('rule-engine.ui.actions_class');
        $callbacksClass = config('rule-engine.ui.callbacks_class');

        $refActions = $actionsClass && class_exists($actionsClass) ? new ReflectionClass($actionsClass) : null;
        $refCallbacks = $callbacksClass && class_exists($callbacksClass) ? new ReflectionClass($callbacksClass) : null;

        foreach ($actions as $i => $a) {
            $name = (string)($a['name'] ?? '');
            if ($name === '') continue;

            $found = false;
            if ($refActions && $refActions->hasMethod($name)) $found = true;
            if ($refCallbacks && $refCallbacks->hasMethod($name)) $found = true;

            if (!$found) $errors[] = "actions.{$i}.name method not found: {$name}";
        }

        return $errors;
    }

    private function validateTriggerLimitsByKey(array $conditions, array $actions, string $triggerKey): array
    {
        $errors = [];

        $allowedOperandTypes = $this->triggers->allowedOperandTypes($triggerKey);
        $allowedOps = $this->triggers->allowedOperators($triggerKey);
        $allowedFacts = $this->triggers->allowedFacts($triggerKey);
        $allowedActions = $this->triggers->allowedActions($triggerKey);

        // Validate conditions
        if ($this->findInvalidNodeForTrigger($conditions, $allowedOperandTypes, $allowedOps, $allowedFacts)) {
            $errors[] = "conditions violate trigger limits for {$triggerKey}";
        }

        // Validate actions
        if ($allowedActions) {
            foreach ($actions as $i => $a) {
                $name = (string)($a['name'] ?? '');
                if ($name && !in_array($name, $allowedActions, true)) {
                    $errors[] = "actions.{$i}.name not allowed for {$triggerKey}";
                }
            }
        }

        return $errors;
    }

    private function findInvalidNodeForTrigger(array $node, ?array $allowedOperandTypes, ?array $allowedOps, ?array $allowedFacts): bool
    {
        if (isset($node['operator'])) {
            foreach ((array)($node['rules'] ?? []) as $child) {
                if (is_array($child) && $this->findInvalidNodeForTrigger($child, $allowedOperandTypes, $allowedOps, $allowedFacts)) return true;
            }
            return false;
        }

        if (($node['type'] ?? null) === 'changed') return false;

        $op = $node['op'] ?? null;
        if ($allowedOps && (!is_string($op) || !in_array($op, $allowedOps, true))) return true;

        foreach (['left','right'] as $side) {
            $operand = (array)($node[$side] ?? []);
            $type = $operand['type'] ?? null;
            if (!is_string($type) || $type === '') return true;
            if ($allowedOperandTypes && !in_array($type, $allowedOperandTypes, true)) return true;

            if ($type === 'fact') {
                $name = $operand['name'] ?? null;
                if (!is_string($name) || $name === '') return true;

                if (!$this->facts->exists($name)) return true;

                if ($allowedFacts && !in_array($name, $allowedFacts, true)) return true;
            }
        }

        return false;
    }

    private function validateLegacyTriggerLimits(array $conditions, array $actions, ?string $model, ?string $event): array
    {
        if (!$model || !$event) {
            return ['model/event is required when triggerKey is not provided'];
        }

        $limits = (array) config('rule-engine.trigger_limits', []);
        $key = $model.'@'.$event;
        $limit = $limits[$key] ?? null;

        if (!$limit) return [];

        $allowedOperandTypes = isset($limit['operand_types']) ? (array)$limit['operand_types'] : null;
        $allowedOps = isset($limit['operators']) ? (array)$limit['operators'] : null;
        $allowedActions = isset($limit['action_names']) ? (array)$limit['action_names'] : null;

        $errors = [];

        if ($this->findInvalidNodeLegacy($conditions, $allowedOperandTypes, $allowedOps)) {
            $errors[] = "conditions violate trigger limits for {$key}";
        }

        if ($allowedActions) {
            foreach ($actions as $i => $a) {
                $name = (string)($a['name'] ?? '');
                if ($name && !in_array($name, $allowedActions, true)) {
                    $errors[] = "actions.{$i}.name not allowed for {$key}";
                }
            }
        }

        return $errors;
    }

    private function findInvalidNodeLegacy(array $node, ?array $allowedOperandTypes, ?array $allowedOps): bool
    {
        if (isset($node['operator'])) {
            foreach ((array)($node['rules'] ?? []) as $child) {
                if (is_array($child) && $this->findInvalidNodeLegacy($child, $allowedOperandTypes, $allowedOps)) return true;
            }
            return false;
        }

        if (($node['type'] ?? null) === 'changed') return false;

        $op = $node['op'] ?? null;
        if ($allowedOps && (!is_string($op) || !in_array($op, $allowedOps, true))) return true;

        foreach (['left','right'] as $side) {
            $operand = (array)($node[$side] ?? []);
            $type = $operand['type'] ?? null;
            if (!is_string($type) || $type === '') return true;
            if ($allowedOperandTypes && !in_array($type, $allowedOperandTypes, true)) return true;
        }

        return false;
    }
}
