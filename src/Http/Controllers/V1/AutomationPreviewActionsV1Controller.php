<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Storageitsolutions\LaravelRuleEngine\Core\ActionRunner;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationEvent;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

class AutomationPreviewActionsV1Controller extends Controller
{
    /**
     * POST /v1/automation-rules/actions/preview
     *
     * Body:
     * {
     *   "event": "awb.created",
     *   "actions": [
     *     { "type":"action", "name":"send_notification", "params": {"email":"x@x.com","description":"..."} }
     *   ],
     *   "sample": { ... } // fields under event root (awb.*)
     * }
     *
     * Executes actions in dry-run mode (best-effort).
     */
    public function __invoke(Request $request, ActionRunner $runner)
    {
        $data = $request->validate([
            'event' => ['required','string'],
            'actions' => ['required','array','min:1'],
            'sample' => ['sometimes','array'],
        ]);

        $ev = AutomationEvent::query()->where('event', $data['event'])->whereNull('deletedAt')->first();
        if (!$ev) {
            return response()->json(['success'=>false,'message'=>'Unknown event'], 422);
        }

        $allowedActionNames = (array)($ev->availableActions ?? []);

        // Normalize actions into internal runner format: {type:"action", name:"...", params:{...}}
        $actions = [];
        $unknown = [];
        foreach ((array)$data['actions'] as $a) {
            $type = $a['type'] ?? 'action';
            $name = $a['name'] ?? ($a['action'] ?? null);

            // also accept API shape: {"type":"send_notification", ...}
            if ($type !== 'action' && $type !== 'callback') {
                $name = $type;
                $type = 'action';
            }

            if (!$name) continue;

            if ($type === 'action' && !in_array($name, $allowedActionNames, true)) {
                $unknown[] = $name;
            }

            $params = (array)($a['params'] ?? []);

            // If API shape, move known fields into params
            foreach (['email','description','to','subject','content','title','message'] as $k) {
                if (array_key_exists($k, $a) && !array_key_exists($k, $params)) {
                    $params[$k] = $a[$k];
                }
            }

            $actions[] = ['type' => $type, 'name' => $name, 'params' => $params];
        }

        if ($unknown) {
            return response()->json([
                'success' => false,
                'message' => 'Some actions are not allowed for this event',
                'data' => ['unknown_actions' => array_values(array_unique($unknown))],
            ], 422);
        }

        $root = explode('.', $data['event'])[0] ?? 'payload';
        $sample = (array)($data['sample'] ?? []);

        $ctx = new RuleContext(
            event: 'api',
            modelType: (string) data_get(($ev->parameters ?? []), 'sources.0.model', 'stdClass'),
            model: (object) [],
            before: null,
            after: [$root => $sample],
            meta: ['dry_run' => true],
            triggerKey: $data['event'],
            entities: [$root => (object) $sample],
        );

        try {
            $results = $runner->run($ctx, $actions);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Action preview failed: '.$e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'event' => $data['event'],
                'root' => $root,
                'sample' => $sample,
                'results' => $results,
            ],
        ]);
    }
}
