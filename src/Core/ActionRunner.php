<?php

namespace Storageitsolutions\LaravelRuleEngine\Core;

use Illuminate\Support\Facades\Bus;
use Storageitsolutions\LaravelRuleEngine\Jobs\RunRuleActionsJob;
use Storageitsolutions\LaravelRuleEngine\Registries\ActionRegistry;
use Storageitsolutions\LaravelRuleEngine\Registries\CallbackRegistry;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class ActionRunner
{
    public function __construct(
        private readonly ActionRegistry $actions,
        private readonly CallbackRegistry $callbacks,
    ) {}

    /**
     * Run actions. If config('rule-engine.queue_actions') is true, actions are queued
     * and this returns an empty result set (formatted by action_results.mode).
     *
     * @param array<int,array{type:string,name:string,params?:array,entity?:string}> $actions
     * @return mixed indexed|merge|both based on config('rule-engine.action_results.mode')
     */
    public function run(RuleContext $ctx, array $actions): mixed
    {
        $runViaQueue = (bool) config('rule-engine.queue_actions', false);

        if ($runViaQueue) {
            $job = new RunRuleActionsJob($ctx, $actions);
            $queue = config('rule-engine.queue_name');
            if ($queue) $job->onQueue($queue);
            Bus::dispatch($job);
            return $this->formatResults([]);
        }

        return $this->runNow($ctx, $actions);
    }

    /**
     * Run actions immediately (bypass queue setting).
     *
     * @param array<int,array{type:string,name:string,params?:array,entity?:string}> $actions
     * @return mixed indexed|merge|both based on config('rule-engine.action_results.mode')
     */
    public function runNow(RuleContext $ctx, array $actions): mixed
    {
        $results = [];

        foreach ($actions as $a) {
            $type = (string)($a['type'] ?? '');
            $name = (string)($a['name'] ?? '');
            $params = (array)($a['params'] ?? []);

            // optional: action can declare which entity it targets
            if (isset($a['entity']) && is_string($a['entity'])) {
                $params['_entity'] = $a['entity'];
            }

            $result = null;

            if ($type === 'action') {
                $result = $this->actions->call($name, $ctx, $params);
            } elseif ($type === 'callback') {
                $result = $this->callbacks->call($name, $ctx, $params);
            } else {
                throw new \InvalidArgumentException("Unknown action type: {$type}");
            }

            $results[] = ['name' => $name, 'result' => $result];
        }

        return $this->formatResults($results);
    }

    /**
     * @param array<int,array{name:string,result:mixed}> $results
     */
    private function formatResults(array $results): mixed
    {
        $mode = (string) data_get(config('rule-engine.action_results'), 'mode', 'indexed');

        if ($mode === 'indexed') {
            return $results;
        }

        $merged = [];
        $policy = (string) data_get(config('rule-engine.action_results'), 'merge_policy', 'overwrite');

        foreach ($results as $item) {
            $r = $item['result'];

            if (!is_array($r)) continue;

            foreach ($r as $k => $v) {
                if ($policy === 'keep_first' && array_key_exists($k, $merged)) continue;
                $merged[$k] = $v;
            }
        }

        if ($mode === 'merge') return $merged;

        if ($mode === 'both') {
            return [
                'merged' => $merged,
                'by_action' => $results,
            ];
        }

        return $results;
    }
}
