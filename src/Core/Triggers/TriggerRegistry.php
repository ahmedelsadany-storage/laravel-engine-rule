<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Triggers;

use Illuminate\Support\Facades\Schema;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationEvent;
use Storageitsolutions\LaravelRuleEngine\Models\RuleTrigger;

final class TriggerRegistry
{
    private ?array $cache = null;

    /**
     * Get all triggers (DB-first if available and non-empty, otherwise config fallback).
     *
     * Priority:
     *  1) automation_events (enabled + not deleted)
     *  2) rule_triggers (is_active)
     *  3) config('rule-engine.triggers')
     *
     * @return array<string,array>
     */
    public function all(): array
    {
        if ($this->cache !== null) return $this->cache;

        // 1) automation_events (DB)
        try {
            if (Schema::hasTable('automation_events')) {
                $rows = AutomationEvent::query()->where('enabled', true)->get();

                if ($rows->count() > 0) {
                    $out = [];

                    foreach ($rows as $row) {
                        // Map automation_events -> internal trigger definition
                        $params = (array)($row->parameters ?? []);
                        $availableActions = (array)($row->availableActions ?? []);

                        // Support two shapes for parameters:
                        //  A) array of parameter objects: [{key,label,type,...},...]
                        //  B) object containing extra metadata: {sources:[...], facts:[...], operators:[...], ...}
                        $facts = $params['facts'] ?? null;
                        $sources = $params['sources'] ?? null;
                        $operators = $params['operators'] ?? null;
                        $operandTypes = $params['operand_types'] ?? ($params['operandTypes'] ?? null);
                        $limits = $params['limits'] ?? null;
                        $handler = $params['handler'] ?? null;

                        // If parameters is a list, derive facts keys automatically
                        if ($facts === null && array_is_list($params)) {
                            $facts = [];
                            foreach ($params as $p) {
                                if (is_array($p) && isset($p['key']) && is_string($p['key'])) {
                                    $facts[] = $p['key'];
                                }
                            }
                        } elseif (is_array($facts) && !empty($facts)) {
                            // Extract fact keys from fact objects if they are objects
                            // Check if first element is an object with 'key' property
                            $firstFact = reset($facts);
                            if (is_array($firstFact) && isset($firstFact['key']) && is_string($firstFact['key'])) {
                                // Facts are objects, extract keys
                                $factKeys = [];
                                foreach ($facts as $fact) {
                                    if (is_array($fact) && isset($fact['key']) && is_string($fact['key'])) {
                                        $factKeys[] = $fact['key'];
                                    }
                                }
                                $facts = $factKeys;
                            }
                            // If facts are already strings, keep them as is
                        }

                        $def = [
                            'label' => $row->name,
                            'description' => $row->description,
                            'parameters' => $row->parameters,
                            'actions' => $availableActions,
                        ];

                        if (is_array($sources)) $def['sources'] = $sources;
                        if (is_array($facts)) $def['facts'] = $facts;
                        if (is_array($operators)) $def['operators'] = $operators;
                        if (is_array($operandTypes)) $def['operand_types'] = $operandTypes;
                        if (is_array($limits)) $def['limits'] = $limits;
                        if (is_string($handler) && $handler !== '') $def['handler'] = $handler;

                        $out[$row->event] = $this->normalize($def);
                    }

                    return $this->cache = $out;
                }
            }
        } catch (\Throwable $e) {
            // ignore and fallback
        }

        // 2) rule_triggers (DB)
        try {
            if (Schema::hasTable('rule_triggers')) {
                $rows = RuleTrigger::query()->where('is_active', true)->get();

                if ($rows->count() > 0) {
                    $out = [];

                    foreach ($rows as $row) {
                        $def = (array)($row->definition ?? []);
                        $def['label'] = $row->label ?? ($def['label'] ?? $row->key);
                        $out[$row->key] = $this->normalize($def);
                    }

                    return $this->cache = $out;
                }
            }
        } catch (\Throwable $e) {
            // ignore and fallback
        }

        // 3) Config fallback (useful in tests / first install)
        $cfg = (array) config('rule-engine.triggers', []);
        foreach ($cfg as $key => $def) {
            if (is_array($def)) $cfg[$key] = $this->normalize($def);
        }

        return $this->cache = $cfg;
    }

    public function clearCache(): void
    {
        $this->cache = null;
    }

    public function exists(string $key): bool
    {
        $all = $this->all();
        return isset($all[$key]);
    }

    public function get(string $key): ?array
    {
        $all = $this->all();
        $t = $all[$key] ?? null;
        return is_array($t) ? $t : null;
    }

    /**
     * Normalize legacy definitions into the newer 'sources' format.
     */
    private function normalize(array $t): array
    {
        if (!isset($t['sources']) && isset($t['model'], $t['event'])) {
            $t['sources'] = [
                [
                    'type' => 'eloquent',
                    'model' => $t['model'],
                    'event' => $t['event'],
                ],
            ];
        }
        return $t;
    }

    /**
     * Return the trigger handler string like "Class@method" if configured.
     */
    public function handler(string $key): ?string
    {
        $t = $this->get($key);
        if (!$t) return null;
        $h = $t['handler'] ?? null;
        return is_string($h) && $h !== '' ? $h : null;
    }

    /**
     * Return primary source (first eloquent source) for convenience.
     *
     * @return array{model:string,event:string}|null
     */
    public function primarySource(string $key): ?array
    {
        $t = $this->get($key);
        if (!$t) return null;

        $sources = (array)($t['sources'] ?? []);
        foreach ($sources as $src) {
            if (!is_array($src)) continue;
            if (($src['type'] ?? null) !== 'eloquent') continue;

            $model = $src['model'] ?? null;
            $event = $src['event'] ?? null;

            if (is_string($model) && $model !== '' && is_string($event) && $event !== '') {
                return ['model' => $model, 'event' => $event];
            }
        }

        return null;
    }

    /**
     * Find all trigger keys matching an eloquent source (model+event).
     *
     * @return array<int,string>
     */
    public function keysFor(string $modelClass, string $event): array
    {
        $out = [];

        foreach ($this->all() as $key => $t) {
            $sources = (array)($t['sources'] ?? []);
            foreach ($sources as $src) {
                if (!is_array($src)) continue;
                if (($src['type'] ?? null) !== 'eloquent') continue;

                $m = $src['model'] ?? null;
                $e = $src['event'] ?? null;

                if ($m === $modelClass && $e === $event) {
                    $out[] = (string)$key;
                    break;
                }
            }
        }

        return $out;
    }

    /** @return array<int,string>|null */
    public function allowedActions(string $key): ?array
    {
        $t = $this->get($key);
        if (!$t) return null;

        // explicit actions allowlist (preferred)
        $actions = $t['actions'] ?? null;
        if (is_array($actions)) return array_values($actions);

        // alternatively from limits.action_names
        $limits = $t['limits'] ?? null;
        if (is_array($limits) && isset($limits['action_names']) && is_array($limits['action_names'])) {
            return array_values($limits['action_names']);
        }

        return null;
    }

    /** @return array<int,string>|null */
    public function allowedFacts(string $key): ?array
    {
        $t = $this->get($key);
        if (!$t) return null;

        $facts = $t['facts'] ?? null;
        return is_array($facts) ? array_values($facts) : null;
    }

    /** @return array<int,string>|null */
    public function allowedOperators(string $key): ?array
    {
        $t = $this->get($key);
        if (!$t) return null;

        $ops = $t['operators'] ?? null;
        if (is_array($ops)) return array_values($ops);

        $limits = $t['limits'] ?? null;
        if (is_array($limits) && isset($limits['operators']) && is_array($limits['operators'])) {
            return array_values($limits['operators']);
        }

        return null;
    }

    /** @return array<int,string>|null */
    public function allowedOperandTypes(string $key): ?array
    {
        $t = $this->get($key);
        if (!$t) return null;

        $types = $t['operand_types'] ?? null;
        if (is_array($types)) return array_values($types);

        $limits = $t['limits'] ?? null;
        if (is_array($limits) && isset($limits['operand_types']) && is_array($limits['operand_types'])) {
            return array_values($limits['operand_types']);
        }

        return null;
    }
}
