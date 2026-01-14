<?php

namespace Storageitsolutions\LaravelRuleEngine;

use Illuminate\Database\Eloquent\Model;
use Storageitsolutions\LaravelRuleEngine\Core\TriggerDispatcher;
use Storageitsolutions\LaravelRuleEngine\Registries\ActionRegistry;
use Storageitsolutions\LaravelRuleEngine\Registries\CallbackRegistry;

final class RuleEngineManager
{
    public function __construct(
        private readonly ActionRegistry $actions,
        private readonly CallbackRegistry $callbacks,
    ) {}

    public function actions(): ActionRegistry
    {
        return $this->actions;
    }

    public function useCallbacks(Callbacks\AbstractRuleCallbacks $callbacks): void
    {
        $this->callbacks->use($callbacks);
    }

    public function callbacks(): CallbackRegistry
    {
        return $this->callbacks;
    }

    /**
     * Manual dispatch for custom events (e.g. export).
     *
     * @param Model $model
     * @param string $event e.g. 'export'
     * @param array $meta  ['run_actions'=>true,'log_runs'=>false]
     * @param array|null $before
     * @param array|null $after
     * @return array outcomes (per-rule)
     */
    public function dispatch(Model $model, string $event, array $meta = [], ?array $before = null, ?array $after = null): array
    {
        dd($model, $event, $meta, $before, $after);
        $ctx = new RuleContext(
            event: $event,
            modelType: get_class($model),
            model: $model,
            before: $before,
            after: $after ?? $model->getAttributes(),
            meta: $meta,
        );

        return app(TriggerDispatcher::class)->dispatch($ctx);
    }
/**
 * Dispatch a predefined automation event by its trigger key (e.g. "order.created").
 * Useful for non-eloquent or cross-model events.
 *
 * @param string $triggerKey
 * @param array $payload  Data to expose to facts (available in ctx.after + ctx.entities['payload'])
 * @param array $meta     ['run_actions'=>true,'log_runs'=>false]
 * @return array outcomes (per-rule)
 */
public function dispatchEvent(string $triggerKey, array $payload = [], array $meta = []): array
{
    $obj = (object) $payload;

    $ctx = new RuleContext(
        event: $triggerKey,
        modelType: get_class($obj),
        model: $obj,
        before: null,
        after: $payload,
        meta: $meta,
        triggerKey: $triggerKey,
        entities: ['payload' => $payload, 'model' => $obj],
    );

    return app(TriggerDispatcher::class)->dispatch($ctx);
}

}
