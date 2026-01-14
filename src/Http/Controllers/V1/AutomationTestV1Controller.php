<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Storageitsolutions\LaravelRuleEngine\Facades\RuleEngine;

class AutomationTestV1Controller extends Controller
{
    public function emit(Request $request)
    {
        $data = $request->validate([
            'event' => ['required','string'],
            'data' => ['required','array'],
        ]);

        // We emit with payload nested under event root name (e.g. order.*)
        // If event is "order.created" => root "order"
        $root = explode('.', $data['event'])[0] ?? 'payload';

        $payload = [
            $root => $data['data'],
        ];

        // Dispatch event in rule-engine (will match rules in DB by event)
        // Actions are executed in TriggerDispatcher::evaluateRules() at line 141
        // when conditions match AND run_actions is true
        $outcomes = RuleEngine::dispatchEvent($data['event'], $payload, ['run_actions' => true]);

        // Enhance outcomes with automation rule details
        $enhancedOutcomes = array_map(function ($outcome) {
            return [
                'automation_rule_id' => $outcome['rule_id'] ?? null,
                'rule_id' => $outcome['rule_id'] ?? null, // Keep for backward compatibility
                'trigger_key' => $outcome['trigger_key'] ?? null,
                'matched' => $outcome['matched'] ?? false,
                'duration_ms' => $outcome['duration_ms'] ?? 0,
                'action_results' => $outcome['action_results'] ?? null,
                'error' => $outcome['error'] ?? null,
            ];
        }, $outcomes);

        return response()->json([
            'success' => true,
            'message' => trans('rule-engine::automation.event_emitted', ['event' => $data['event']]),
            'data' => [
                'event' => $data['event'],
                'payload' => $payload[$root],
                'outcomes' => $enhancedOutcomes, // Contains automation rule IDs and evaluation results
            ],
        ], 201);
    }
}
