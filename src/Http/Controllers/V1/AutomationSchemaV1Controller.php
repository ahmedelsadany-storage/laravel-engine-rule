<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Storageitsolutions\LaravelRuleEngine\Core\Actions\BuiltInActionsMetadata;
use Storageitsolutions\LaravelRuleEngine\Core\Operators\OperatorAliases;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationEvent;

class AutomationSchemaV1Controller extends Controller
{
    /**
     * GET /v1/automation-rules/schema?event=awb.created
     *
     * Returns UI schema for a specific event:
     * - facts (conditions) + allowed operators per fact
     * - value callbacks per fact (optional)
     * - allowed actions for the event + metadata/parameters
     */
    public function __invoke(Request $request)
    {
        $eventKey = (string) $request->query('event', '');
        if ($eventKey === '') {
            return response()->json(['success'=>false,'message'=>'Missing query param: event'], 422);
        }

        $ev = AutomationEvent::query()
            ->where('event', $eventKey)
            ->whereNull('deletedAt')
            ->first();

        if (!$ev) {
            return response()->json(['success'=>false,'message'=>'Unknown event'], 404);
        }

        $params = (array)($ev->parameters ?? []);
        $facts = (array)($params['facts'] ?? []);
        $operatorsByFact = (array)($params['operators_by_fact'] ?? []);
        $valueCallbacks = (array)($params['value_callbacks'] ?? []);

        $allActionsMeta = collect(BuiltInActionsMetadata::list())->keyBy('type');
        $allowedActionTypes = (array)($ev->availableActions ?? []);

        $allowedActions = collect($allowedActionTypes)->map(function ($type) use ($allActionsMeta) {
            $meta = $allActionsMeta->get($type);
            return $meta ?: ['type'=>$type, 'name'=>$type, 'description'=>null, 'parameters'=>[]];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'event' => [
                    'event' => $ev->event,
                    'name' => $ev->name,
                    'description' => $ev->description,
                ],
                'facts' => $facts,
                'operators_by_fact' => $operatorsByFact,
                'value_callbacks' => $valueCallbacks,
                'operators' => OperatorAliases::apiList(),
                'allowed_actions' => $allowedActions,
            ],
        ]);
    }
}
