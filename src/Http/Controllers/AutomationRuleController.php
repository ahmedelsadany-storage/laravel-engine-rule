<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Controllers;

use Illuminate\Routing\Controller;
use Storageitsolutions\LaravelRuleEngine\Core\RuleValidator;
use Storageitsolutions\LaravelRuleEngine\Core\Triggers\TriggerRegistry;
use Storageitsolutions\LaravelRuleEngine\Http\Requests\StoreAutomationRuleRequest;
use Storageitsolutions\LaravelRuleEngine\Http\Requests\UpdateAutomationRuleRequest;
use Storageitsolutions\LaravelRuleEngine\Http\Resources\AutomationRuleResource;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationRule;

class AutomationRuleController extends Controller
{
    public function index()
    {
        $q = AutomationRule::query()->orderByDesc('id');

        if (request()->filled('owner_id')) {
            $q->where('owner_id', (string) request('owner_id'));
        }
        if (request()->filled('event')) {
            $q->where('event', (string) request('event'));
        }
        if (request()->filled('enabled')) {
            $q->where('enabled', filter_var(request('enabled'), FILTER_VALIDATE_BOOLEAN));
        }

        return AutomationRuleResource::collection($q->paginate(50));
    }

    public function show(AutomationRule $automationRule)
    {
        return new AutomationRuleResource($automationRule);
    }

    public function store(StoreAutomationRuleRequest $request, RuleValidator $validator, TriggerRegistry $triggers)
    {
        $data = $request->validated();

        $triggerKey = $data['event'];

        // normalize conditions into boolean node when client sends list + conditionOperator
        $conditions = (array)($data['conditions'] ?? []);
        if (!isset($conditions['operator']) && array_is_list($conditions)) {
            $op = strtoupper((string)($data['conditionOperator'] ?? 'AND'));
            if (!in_array($op, ['AND','OR'], true)) $op = 'AND';
            $conditions = ['operator' => $op, 'rules' => $conditions];
        }

        $actions = (array)($data['actions'] ?? []);

        // ensure trigger exists
        if (!$triggers->exists($triggerKey)) {
            return response()->json(['message' => 'Unknown event: '.$triggerKey], 422);
        }

        $validator->validateOrThrow(
            conditions: $conditions,
            actions: $actions,
            model: null,
            event: null,
            triggerKey: $triggerKey
        );

        // save original form (conditions array as provided) to preserve UI intent
        $rule = AutomationRule::query()->create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'event' => $triggerKey,
            'owner_id' => $data['owner_id'],
            'conditions' => $data['conditions'] ?? [],
            'conditionOperator' => $data['conditionOperator'] ?? 'and',
            'actions' => $data['actions'],
            'priority' => $data['priority'] ?? 0,
            'enabled' => $data['enabled'] ?? true,
            'stop_on_match' => $data['stop_on_match'] ?? false,
        ]);

        return (new AutomationRuleResource($rule))->response()->setStatusCode(201);
    }

    public function update(UpdateAutomationRuleRequest $request, AutomationRule $automationRule, RuleValidator $validator, TriggerRegistry $triggers)
    {
        $data = $request->validated();

        $triggerKey = (string)($data['event'] ?? $automationRule->event);

        $conditionsRaw = $data['conditions'] ?? $automationRule->conditions ?? [];
        $conditions = (array) $conditionsRaw;

        $condOp = $data['conditionOperator'] ?? $automationRule->conditionOperator ?? 'and';

        if (!isset($conditions['operator']) && array_is_list($conditions)) {
            $op = strtoupper((string)$condOp);
            if (!in_array($op, ['AND','OR'], true)) $op = 'AND';
            $conditions = ['operator' => $op, 'rules' => $conditions];
        }

        $actions = (array)($data['actions'] ?? $automationRule->actions ?? []);

        if (!$triggers->exists($triggerKey)) {
            return response()->json(['message' => 'Unknown event: '.$triggerKey], 422);
        }

        $validator->validateOrThrow(
            conditions: $conditions,
            actions: $actions,
            model: null,
            event: null,
            triggerKey: $triggerKey
        );

        $automationRule->update($data);

        return new AutomationRuleResource($automationRule->fresh());
    }

    public function destroy(AutomationRule $automationRule)
    {
        $automationRule->delete();
        return response()->json(['deleted' => true]);
    }
}
