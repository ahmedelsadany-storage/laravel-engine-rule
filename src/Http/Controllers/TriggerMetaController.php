<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;

class TriggerMetaController extends Controller
{
    /**
     * Returns allowed operand types / operators / action names for a given Model@event
     * GET /api/rule-engine/triggers/limits?model=App\Models\X&event=created
     */
    public function limits(Request $request)
    {
        $model = (string) $request->query('model', '');
        $event = (string) $request->query('event', '');

        $key = $model && $event ? ($model.'@'.$event) : null;

        $limits = config('rule-engine.trigger_limits', []);
        $payload = $key ? ($limits[$key] ?? null) : null;

        return response()->json([
            'key' => $key,
            'limits' => $payload,
            'all_keys' => $key ? null : array_keys($limits),
        ]);
    }
}
