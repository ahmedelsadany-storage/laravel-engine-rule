<?php

namespace Storageitsolutions\LaravelRuleEngine\Core;

use Illuminate\Database\Eloquent\Model;
use Storageitsolutions\LaravelRuleEngine\Core\Triggers\TriggerHandlerInvoker;
use Storageitsolutions\LaravelRuleEngine\Core\Triggers\TriggerRegistry;
use Storageitsolutions\LaravelRuleEngine\Models\RuleRun;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class TriggerDispatcher
{
    public function __construct(
        private readonly RulesRepository $rules,
        private readonly ConditionEvaluator $evaluator,
        private readonly ActionRunner $actions,
        private readonly RuleValidator $validator,
        private readonly TriggerRegistry $triggers,
        private readonly TriggerHandlerInvoker $handlers,
    ) {}

    public function handleEloquentEvent(string $event, Model $model): void
    {
        $ctx = new RuleContext(
            event: $event,
            modelType: get_class($model),
            model: $model,
            before: $event === 'updated' ? $model->getOriginal() : null,
            after: $model->getAttributes(),
            meta: [],
            triggerKey: null,
            entities: ['model' => $model],
        );

        $this->dispatch($ctx); // return ignored
    }

    /**
     * Manual dispatch (useful for custom events like 'export').
     *
     * meta options:
     * - run_actions (bool) default true
     * - log_runs (bool) override config('rule-engine.log_runs')
     * - stop_on_match (bool|null) override per rule
     *
     * If ctx->triggerKey is null, dispatcher will match triggers by (modelType + event).
     *
     * @return array<int,array{trigger_key:?string,rule_id:int,matched:bool,duration_ms:int,action_results:mixed,error:?string}>
     */
    public function dispatch(RuleContext $ctx): array
    {
        if ($ctx->model instanceof Model && $this->shouldIgnore($ctx->model)) {
            return [];
        }

        // Explicit trigger
        if ($ctx->triggerKey) {
            return $this->dispatchForTrigger($ctx, $ctx->triggerKey);
        }

        // Match configured triggers (predefined event functions)
        $keys = $this->triggers->keysFor($ctx->modelType, $ctx->event);

        // Backward compatible: no triggers => use model/event rules
        if (!$keys) {
            return $this->dispatchLegacy($ctx);
        }

        $allOutcomes = [];

        foreach ($keys as $triggerKey) {
            $tdef = $this->triggers->get($triggerKey) ?? [];

            $ctx2 = new RuleContext(
                event: $ctx->event,
                modelType: $ctx->modelType,
                model: $ctx->model,
                before: $ctx->before,
                after: $ctx->after,
                meta: $ctx->meta,
                triggerKey: $triggerKey,
                entities: $ctx->entities,
            );

            $contexts = $this->handlers->invoke($this->triggers->handler($triggerKey), $ctx2, $tdef);

            foreach ($contexts as $ctx3) {
                $allOutcomes = array_merge($allOutcomes, $this->dispatchForTrigger($ctx3, $triggerKey));
            }
        }

        return $allOutcomes;
    }

    private function dispatchLegacy(RuleContext $ctx): array
    {
        $modelClass = $ctx->modelType;
        $rules = $this->rules->getActiveRulesFor($modelClass, $ctx->event);

        return $this->evaluateRules($ctx, $rules, null);
    }

    private function dispatchForTrigger(RuleContext $ctx, string $triggerKey): array
    {
        $rules = $this->rules->getActiveRulesForTrigger($triggerKey);

        return $this->evaluateRules($ctx, $rules, $triggerKey);
    }

    /**
     * @param \Illuminate\Support\Collection<int,\Storageitsolutions\LaravelRuleEngine\Models\Rule> $rules
     * @return array<int,array{trigger_key:?string,rule_id:int,matched:bool,duration_ms:int,action_results:mixed,error:?string}>
     */
    private function evaluateRules(RuleContext $ctx, $rules, ?string $triggerKey): array
    {
        $outcomes = [];
        foreach ($rules as $rule) {
            $start = microtime(true);

            $cond = $this->normalizeConditions($rule);
        
            $acts = (array) ($rule->actions ?? []);

            $matched = false;
            $results = null;
            $error = null;

            // try {
                $this->validator->validateOrThrow(
                    conditions: $cond,
                    actions: $acts,
                    model: $ctx->modelType,
                    event: $ctx->event,
                    triggerKey: ($rule->trigger_key ?? null) ?: $triggerKey,
                );

                $matched = $this->evaluator->matches($ctx, $cond);
                $runActions = (bool)($ctx->meta['run_actions'] ?? true);
                if ($matched && $runActions) {
                    $results = $this->actions->run($ctx, $acts);
                }
            // } catch (\Throwable $e) {
            //     $error = $e->getMessage();
            // }

            $durationMs = (int) round((microtime(true) - $start) * 1000);

            $outcomes[] = [
                'trigger_key' => $rule->trigger_key ?: $triggerKey,
                'rule_id' => (int)$rule->id,
                'matched' => (bool)$matched,
                'duration_ms' => $durationMs,
                'action_results' => $results,
                'error' => $error,
            ];

            $logRuns = $ctx->meta['log_runs'] ?? config('rule-engine.log_runs', true);

            if ($logRuns && $ctx->model instanceof Model && $rule instanceof \Storageitsolutions\LaravelRuleEngine\Models\Rule) {
                RuleRun::query()->create([
                    'rule_id' => $rule->id,
                    'model_type' => $ctx->modelType,
                    'model_id' => $ctx->model->getKey(),
                    'event' => $ctx->event,
                    'trigger_key' => $rule->trigger_key ?: $triggerKey,
                    'matched' => $matched,
                    'duration_ms' => $durationMs,
                    'action_results' => $results,
                    'error' => $error,
                ]);
            }

            $stopOverride = $ctx->meta['stop_on_match'] ?? null;
            $shouldStop = is_bool($stopOverride) ? $stopOverride : (bool)$rule->stop_on_match;

            if ($matched && $shouldStop) break;
        }

        return $outcomes;
    }


/**
 * Normalize conditions representation:
 * - If root boolean node exists: keep it.
 * - If conditions is a list and rule has conditionOperator/condition_operator: wrap into boolean node.
 */

/**
 * Normalize conditions into a boolean expression tree.
 *
 * Supported inputs:
 * 1) Boolean node:
 *    { "operator": "AND|OR", "rules": [ ... ] }
 *
 * 2) Flat list with a single operator (legacy/compatible):
 *    conditions: [ leaf, leaf, ... ] + conditionOperator: "and|or"
 *
 * 3) Flat list with mixed operators (NEW):
 *    conditions: [
 *      { ...leaf1... },
 *      { "bool": "and", ...leaf2... },
 *      { "bool": "or",  ...leaf3... }
 *    ]
 *
 * - "bool" (or "join") combines the current item with the previous one.
 * - Precedence: AND binds tighter than OR (like SQL):
 *     A AND B OR C  =>  (A AND B) OR C
 * - For explicit parentheses, use group nodes in the list:
 *    { "group": { "operator": "OR", "rules": [ ... ] } }
 */
private function normalizeConditions($rule): array
{
    $cond = (array) ($rule->conditions ?? []);

    // Already a boolean node
    if (isset($cond['operator']) && isset($cond['rules'])) {
        return $cond;
    }

    // Array of leaf nodes => wrap / parse
    if (array_is_list($cond)) {
        $defaultOp = null;

        if (isset($rule->conditionOperator) && is_string($rule->conditionOperator)) {
            $defaultOp = $rule->conditionOperator;
        } elseif (isset($rule->condition_operator) && is_string($rule->condition_operator)) {
            $defaultOp = $rule->condition_operator;
        }

        $defaultOp = strtoupper((string)($defaultOp ?: 'AND'));
        if (!in_array($defaultOp, ['AND', 'OR'], true)) $defaultOp = 'AND';

        // Detect mixed boolean operators
        $hasMixed = false;
        foreach ($cond as $i => $item) {
            if (!is_array($item)) continue;
            if (array_key_exists('bool', $item) || array_key_exists('join', $item) || array_key_exists('group', $item)) {
                $hasMixed = true;
                break;
            }
        }

        if (!$hasMixed) {
            return [
                'operator' => $defaultOp,
                'rules' => $cond,
            ];
        }

        // Parse mixed operators into OR-of-AND terms (AND precedence over OR)
        $terms = [];
        $current = [];

        foreach ($cond as $i => $item) {
            if (!is_array($item)) continue;

            // Group node: { group: {operator,rules} }
            if (isset($item['group']) && is_array($item['group'])) {
                $join = strtoupper((string)($item['bool'] ?? $item['join'] ?? $defaultOp));
                if (!in_array($join, ['AND', 'OR'], true)) $join = $defaultOp;

                $node = $item['group'];

                if ($i === 0) {
                    $current[] = $node;
                    continue;
                }

                if ($join === 'OR') {
                    if ($current) $terms[] = $current;
                    $current = [$node];
                } else {
                    $current[] = $node;
                }

                continue;
            }

            $join = strtoupper((string)($item['bool'] ?? $item['join'] ?? ($i === 0 ? 'AND' : $defaultOp)));
            if (!in_array($join, ['AND', 'OR'], true)) $join = $defaultOp;

            // Remove bool/join keys so evaluator sees a clean leaf
            unset($item['bool'], $item['join']);

            if ($i === 0) {
                $current[] = $item;
                continue;
            }

            if ($join === 'OR') {
                if ($current) $terms[] = $current;
                $current = [$item];
            } else {
                $current[] = $item;
            }
        }

        if ($current) $terms[] = $current;

        // Build tree
        if (count($terms) === 1) {
            $only = $terms[0];
            if (count($only) === 1) return $only[0];

            return [
                'operator' => 'AND',
                'rules' => $only,
            ];
        }

        $orRules = [];
        foreach ($terms as $t) {
            if (count($t) === 1) {
                $orRules[] = $t[0];
            } else {
                $orRules[] = [
                    'operator' => 'AND',
                    'rules' => $t,
                ];
            }
        }

        return [
            'operator' => 'OR',
            'rules' => $orRules,
        ];
    }
    return $cond;
}

    private function shouldIgnore(Model $model): bool
    {
        $ignore = config('rule-engine.ignore_models', []);
        return in_array(get_class($model), $ignore, true);
    }
}
