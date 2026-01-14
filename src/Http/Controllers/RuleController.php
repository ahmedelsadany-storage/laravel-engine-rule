<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Controllers;

use Illuminate\Routing\Controller;
use Storageitsolutions\LaravelRuleEngine\Core\RuleValidator;
use Storageitsolutions\LaravelRuleEngine\Core\Triggers\TriggerRegistry;
use Storageitsolutions\LaravelRuleEngine\Http\Requests\StoreRuleRequest;
use Storageitsolutions\LaravelRuleEngine\Http\Requests\UpdateRuleRequest;
use Storageitsolutions\LaravelRuleEngine\Http\Resources\RuleResource;
use Storageitsolutions\LaravelRuleEngine\Models\Rule;

class RuleController extends Controller
{
    public function index()
    {
        $rules = Rule::query()->orderByDesc('id')->paginate(50);
        return RuleResource::collection($rules);
    }

    public function show(Rule $rule)
    {
        return new RuleResource($rule);
    }

    public function store(StoreRuleRequest $request, RuleValidator $validator, TriggerRegistry $triggers)
    {
        $data = $request->validated();

        $triggerKey = $data['trigger_key'] ?? null;
        if (is_string($triggerKey) && $triggerKey !== '') {
            $primary = $triggers->primarySource($triggerKey);
            if ($primary) {
                $data['model'] = $data['model'] ?? $primary['model'];
                $data['event'] = $data['event'] ?? $primary['event'];
            }
        }

        $validator->validateOrThrow(
            conditions: $data['conditions'],
            actions: $data['actions'],
            model: (string)($data['model'] ?? ''),
            event: (string)($data['event'] ?? ''),
            triggerKey: is_string($triggerKey) ? $triggerKey : null,
        );

        $rule = Rule::query()->create($data);

        return (new RuleResource($rule))->response()->setStatusCode(201);
    }

    public function update(UpdateRuleRequest $request, Rule $rule, RuleValidator $validator, TriggerRegistry $triggers)
    {
        $data = $request->validated();

        $triggerKey = array_key_exists('trigger_key', $data) ? $data['trigger_key'] : $rule->trigger_key;

        if (is_string($triggerKey) && $triggerKey !== '') {
            $primary = $triggers->primarySource($triggerKey);
            if ($primary) {
                $data['model'] = $data['model'] ?? $rule->model ?? $primary['model'];
                $data['event'] = $data['event'] ?? $rule->event ?? $primary['event'];
            }
        }

        $conditions = array_key_exists('conditions', $data) ? $data['conditions'] : (array)$rule->conditions;
        $actions = array_key_exists('actions', $data) ? $data['actions'] : (array)$rule->actions;

        $model = (string)($data['model'] ?? $rule->model ?? '');
        $event = (string)($data['event'] ?? $rule->event ?? '');

        $validator->validateOrThrow(
            conditions: $conditions,
            actions: $actions,
            model: $model,
            event: $event,
            triggerKey: is_string($triggerKey) ? $triggerKey : null,
        );

        $rule->fill($data)->save();

        return new RuleResource($rule);
    }

    public function destroy(Rule $rule)
    {
        $rule->delete();
        return response()->noContent();
    }
}
