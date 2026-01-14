<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Storageitsolutions\LaravelRuleEngine\Core\ActionRunner;
use Storageitsolutions\LaravelRuleEngine\Core\ConditionEvaluator;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationEvent;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

class AutomationRunInlineV1Controller extends Controller
{
    public function __invoke(Request $request, ConditionEvaluator $evaluator, ActionRunner $runner)
    {
        $data = $request->validate([
            'event' => ['required','string'],
            'conditions' => ['required','array'],
            'actions' => ['sometimes','array'],
            'sample' => ['sometimes','array'],
            'run_actions' => ['sometimes','boolean'],
            'run_when_not_match' => ['sometimes','boolean'],
        ]);

        $ev = AutomationEvent::query()->where('event', $data['event'])->whereNull('deletedAt')->first();
        if (!$ev) {
            return response()->json(['success'=>false,'message'=>'Unknown event'], 422);
        }

        $root = explode('.', $data['event'])[0] ?? 'payload';
        $sample = (array)($data['sample'] ?? []);

        $ctx = new RuleContext(
            event: 'api',
            modelType: (string) data_get(($ev->parameters ?? []), 'sources.0.model', 'stdClass'),
            model: (object) [],
            before: null,
            after: [$root => $sample],
            meta: ['dry_run' => false],
            triggerKey: $data['event'],
            entities: [$root => (object) $sample],
        );

        // Evaluate conditions
        try {
            $matches = (bool) $evaluator->matches($ctx, $data['conditions']);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid conditions tree: '.$e->getMessage(),
            ], 422);
        }

        $runActions = (bool)($data['run_actions'] ?? true);
        $runWhenNotMatch = (bool)($data['run_when_not_match'] ?? false);

        // Normalize actions into internal runner format
        $allowedActionNames = (array)($ev->availableActions ?? []);
        $actionsIn = (array)($data['actions'] ?? []);
        $actions = [];
        $unknown = [];

        foreach ($actionsIn as $a) {
            $type = $a['type'] ?? 'action';
            $name = $a['name'] ?? ($a['action'] ?? null);

            // Accept API shape: {"type":"send_email", ...}
            if ($type !== 'action' && $type !== 'callback') {
                $name = $type;
                $type = 'action';
            }

            if (!$name) continue;

            if ($type === 'action' && !in_array($name, $allowedActionNames, true)) {
                $unknown[] = $name;
            }

            $params = (array)($a['params'] ?? []);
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

        // Execute actions if allowed
        $results = [];
        $executed = false;
        $skippedReason = null;

        if ($runActions && ($matches || $runWhenNotMatch)) {
            if (empty($actions)) {
                $skippedReason = 'No actions provided';
            } else {
                try {
                    $results = $runner->run($ctx, $actions);
                    $executed = true;
                } catch (\Throwable $e) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Inline run failed: '.$e->getMessage(),
                    ], 422);
                }
            }
        } else {
            $skippedReason = $matches ? 'run_actions=false' : 'conditions_not_matched';
        }

        return response()->json([
            'success' => true,
            'data' => [
                'event' => $data['event'],
                'root' => $root,
                'sample' => $sample,
                'matches' => $matches,
                'executed' => $executed,
                'skipped_reason' => $skippedReason,
                'results' => $results,
            ],
        ]);
    }
}
