<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Storageitsolutions\LaravelRuleEngine\Core\ConditionEvaluator;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationEvent;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

class AutomationValidateV1Controller extends Controller
{
    /**
     * POST /v1/automation-rules/rules/validate
     *
     * Body:
     * {
     *   "event": "awb.created",
     *   "conditions": { ... },    // same tree format
     *   "actions": [ ... ],       // optional (validated against event.availableActions)
     *   "sample": { ... }         // optional payload for evaluation (fields under event root, e.g. awb.*)
     * }
     */
    public function __invoke(Request $request, ConditionEvaluator $evaluator)
    {
        $data = $request->validate([
            'event' => ['required','string'],
            'conditions' => ['required','array'],
            'actions' => ['sometimes','array'],
            'sample' => ['sometimes','array'],
        ]);

        $ev = AutomationEvent::query()->where('event', $data['event'])->whereNull('deletedAt')->first();
        if (!$ev) {
            return response()->json(['success'=>false,'message'=>'Unknown event'], 422);
        }

        $root = explode('.', $data['event'])[0] ?? 'payload';
        $sample = (array)($data['sample'] ?? []);

        // Build a minimal context. The evaluator relies mainly on ->after and ->meta
        $ctx = new RuleContext(
            event: 'api',
            modelType: (string) data_get(($ev->parameters ?? []), 'sources.0.model', 'stdClass'),
            model: (object) [],
            before: null,
            after: [$root => $sample],
            meta: ['dry_run' => true, 'run_actions' => false],
            triggerKey: $data['event'],
            entities: [$root => (object) $sample],
        );

        try {
            $matches = $evaluator->matches($ctx, $data['conditions']);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid conditions tree: '.$e->getMessage(),
            ], 422);
        }

        $allowed = (array)($ev->availableActions ?? []);
        $unknown = [];
        foreach ((array)($data['actions'] ?? []) as $a) {
            $t = $a['type'] ?? null;
            if ($t && !in_array($t, $allowed, true)) {
                $unknown[] = $t;
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'event' => $data['event'],
                'root' => $root,
                'sample' => $sample,
                'matches' => (bool)$matches,
                'unknown_action_types' => array_values(array_unique($unknown)),
            ],
        ]);
    }
}
