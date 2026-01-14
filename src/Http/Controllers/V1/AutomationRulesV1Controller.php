<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Storageitsolutions\LaravelRuleEngine\Core\Actions\BuiltInActionsMetadata;
use Storageitsolutions\LaravelRuleEngine\Core\Operators\OperatorAliases;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationRule;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationEvent;

class AutomationRulesV1Controller extends Controller
{
    public function index(Request $request)
    {
        $query = AutomationRule::query()->whereNull('deletedAt');

        if ($request->filled('event')) {
            $query->where('event', $request->string('event'));
        }
        if ($request->filled('owner_id')) {
            $query->where('owner_id', $request->string('owner_id'));
        }

        $rules = $query->orderByDesc('priority')->get()->map(function (AutomationRule $r) {
            return $this->decorateRule($r);
        })->values();

        return response()->json([
            'success' => true,
            'data' => $rules,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required','string'],
            'description' => ['nullable','string'],
            'event' => ['required','string'],
            'enabled' => ['required','boolean'],
            'priority' => ['nullable','numeric'],
            'conditions' => ['required'], // allow object tree
            'actions' => ['required','array'],
            'owner_id' => ['nullable','string'],
        ]);

        // ensure event exists
        $ev = AutomationEvent::query()->where('event', $data['event'])->whereNull('deletedAt')->first();
        if (!$ev) {
            return response()->json(['success'=>false,'message'=>'Unknown event'], 422);
        }

        // normalize owner_id: if not provided, keep placeholder
        $owner = $data['owner_id'] ?? 'unknown';

        $rule = new AutomationRule();
        $rule->name = $data['name'];
        $rule->description = $data['description'] ?? null;
        $rule->event = $data['event'];
        $rule->owner_id = $owner;
        $rule->enabled = (bool)$data['enabled'];
        $rule->priority = (float)($data['priority'] ?? 0);

        // store conditions tree exactly as incoming (like your Postman)
        $rule->conditions = $data['conditions'];

        // store actions; we will decorate with metadata in responses
        $rule->actions = $data['actions'];

        $rule->save();

        return response()->json([
            'success' => true,
            'data' => $this->decorateRule($rule),
            'message' => trans('rule-engine::automation.rule_created'),
        ], 201);
    }

    public function update(Request $request, AutomationRule $rule)
    {
        $data = $request->validate([
            'name' => ['sometimes','string'],
            'description' => ['sometimes','nullable','string'],
            'enabled' => ['sometimes','boolean'],
            'priority' => ['sometimes','numeric'],
            'conditions' => ['sometimes'],
            'actions' => ['sometimes','array'],
        ]);

        foreach ($data as $k => $v) {
            $rule->{$k} = $v;
        }
        $rule->save();

        return response()->json([
            'success' => true,
            'data' => $this->decorateRule($rule),
            'message' => trans('rule-engine::automation.rule_updated'),
        ]);
    }

    private function decorateRule(AutomationRule $r): array
    {
        $actionsMeta = collect(BuiltInActionsMetadata::list())->keyBy('type');

        $decoratedActions = collect($r->actions ?? [])->map(function ($a) use ($actionsMeta) {
            $type = $a['type'] ?? null;
            $meta = $type ? ($actionsMeta[$type] ?? null) : null;
            if ($meta) {
                $a['metadata'] = $meta;
            }
            return $a;
        })->values();

        return [
            'id' => $r->id,
            'name' => $r->name,
            'description' => $r->description,
            'event' => $r->event,
            'owner_id' => $r->owner_id,
            'conditions' => $r->conditions,
            'actions' => $decoratedActions,
            'priority' => $r->priority,
            'enabled' => (bool)$r->enabled,
            'createdAt' => $r->createdAt,
            'updatedAt' => $r->updatedAt,
            'deletedAt' => $r->deletedAt,
        ];
    }
}
