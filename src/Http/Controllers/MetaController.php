<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Storageitsolutions\LaravelRuleEngine\Core\Operands\OperandResolverRegistry;
use Storageitsolutions\LaravelRuleEngine\Core\Operators\OperatorRegistry;
use Storageitsolutions\LaravelRuleEngine\Core\Triggers\TriggerRegistry;
use Storageitsolutions\LaravelRuleEngine\Registries\ActionRegistry;
use Storageitsolutions\LaravelRuleEngine\Registries\CallbackRegistry;
use Storageitsolutions\LaravelRuleEngine\Registries\FactRegistry;

class MetaController extends Controller
{
    /**
     * Legacy: GET /rule-engine/meta/models
     */
    public function models()
    {
        $models = (array) config('rule-engine.ui.models', []);

        $out = [];
        foreach ($models as $key => $meta) {
            if (is_string($meta)) {
                $out[] = ['key' => (string)$key, 'label' => (string)$key, 'class' => $meta];
                continue;
            }
            if (is_array($meta)) {
                $out[] = [
                    'key' => (string)$key,
                    'label' => (string)($meta['label'] ?? $key),
                    'class' => (string)($meta['class'] ?? ''),
                ];
            }
        }

        return response()->json($out);
    }

    /**
     * Legacy: GET /rule-engine/meta/models/{key}/fields
     */
    public function fields(string $key)
    {
        $models = (array) config('rule-engine.ui.models', []);
        $meta = $models[$key] ?? null;

        $class = is_string($meta) ? $meta : (is_array($meta) ? ($meta['class'] ?? null) : null);
        if (!is_string($class) || $class === '' || !class_exists($class)) {
            return response()->json(['message' => 'Unknown model key'], 404);
        }

        $model = app($class);
        $table = method_exists($model, 'getTable') ? $model->getTable() : null;
        if (!is_string($table) || $table === '') {
            return response()->json(['message' => 'Model has no table'], 422);
        }

        if (!Schema::hasTable($table)) {
            return response()->json(['message' => 'Table not found'], 404);
        }

        $cols = Schema::getColumnListing($table);

        $out = [];
        foreach ($cols as $col) {
            $type = null;
            try {
                $type = DB::getSchemaBuilder()->getColumnType($table, $col);
            } catch (\Throwable $e) {
                $type = null;
            }

            $out[] = [
                'name' => $col,
                'type' => $type,
            ];
        }

        return response()->json($out);
    }

    /**
     * GET /rule-engine/meta/triggers
     *
     * - If config('rule-engine.triggers') is set, returns predefined triggers (recommended).
     * - Otherwise (or additionally), returns legacy triggers derived from ui.models + events.
     */
    public function triggers(TriggerRegistry $triggers)
    {
        $out = [];

        // New, predefined triggers
        foreach ($triggers->all() as $key => $t) {
            $out[] = [
                'kind' => 'predefined',
                'key' => (string)$key,
                'label' => (string)($t['label'] ?? $key),
                'sources' => (array)($t['sources'] ?? []),
            ];
        }

        // Legacy model-based triggers (for backwards compatibility / tests)
        $models = (array) config('rule-engine.ui.models', []);
        $events = (array) config('rule-engine.events', ['created','updated','deleted']);

        foreach ($models as $modelKey => $meta) {
            $class = is_string($meta) ? $meta : (is_array($meta) ? ($meta['class'] ?? null) : null);
            if (!is_string($class) || $class === '') continue;

            foreach ($events as $event) {
                $out[] = [
                    'kind' => 'legacy',
                    'model_key' => (string)$modelKey,
                    'model' => $class,
                    'event' => (string)$event,
                    'key' => $class.'@'.$event,
                    'label' => $class.' '.$event,
                ];
            }
        }

        return response()->json($out);
    }

    /**
     * New: GET /rule-engine/meta/facts?trigger_key=...
     */
    public function facts(Request $request, FactRegistry $facts)
    {
        $triggerKey = $request->query('trigger_key');
        $triggerKey = is_string($triggerKey) && $triggerKey !== '' ? $triggerKey : null;

        return response()->json($facts->forTrigger($triggerKey));
    }

    /**
     * GET /rule-engine/meta/operators
     */
    public function operators(OperatorRegistry $ops)
    {
        return response()->json($ops->all());
    }

    /**
     * GET /rule-engine/meta/actions
     */
    public function actions(ActionRegistry $actions)
    {
        return response()->json($actions->allMeta());
    }

    /**
     * GET /rule-engine/meta/callbacks
     */
    public function callbacks(CallbackRegistry $callbacks)
    {
        return response()->json(array_map(fn($n) => ['name' => $n, 'label' => $n], $callbacks->names()));
    }

    /**
     * GET /rule-engine/meta/trigger-schema
     *
     * Supports:
     *  - trigger_key=... (predefined triggers)
     *  - model_key=...&event=... (legacy triggers derived from ui.models)
     *  - model=...&event=... (legacy direct)
     */
    public function triggerSchema(
        Request $request,
        TriggerRegistry $triggers,
        OperatorRegistry $ops,
        OperandResolverRegistry $operands,
        ActionRegistry $actions,
        FactRegistry $facts,
    ) {
        // 1) Predefined trigger schema
        $triggerKey = (string) $request->query('trigger_key', '');
        if ($triggerKey && $triggers->exists($triggerKey)) {
            $allowedOps = $triggers->allowedOperators($triggerKey);
            $allowedOperandTypes = $triggers->allowedOperandTypes($triggerKey);
            $allowedActions = $triggers->allowedActions($triggerKey);

            $operators = $ops->all();
            if ($allowedOps) {
                $operators = array_intersect_key($operators, array_flip($allowedOps));
            }

            $operandTypes = $allowedOperandTypes ?: $operands->supportedTypes();

            $actionNames = $actions->names();
            if ($allowedActions) {
                $actionNames = array_values(array_filter($actionNames, fn($n) => in_array($n, $allowedActions, true)));
            }

            return response()->json([
                'kind' => 'predefined',
                'trigger_key' => $triggerKey,
                'operand_types' => array_values($operandTypes),
                'operators' => array_values($operators),
                'actions' => array_map(fn($n) => ['name' => $n, 'label' => $n], $actionNames),
                'facts' => $facts->forTrigger($triggerKey),
            ]);
        }

        // 2) Legacy schema from model_key/event or model/event
        $event = (string) $request->query('event', '');
        $model = (string) $request->query('model', '');

        $modelKey = $request->query('model_key');
        if (!$model && is_string($modelKey) && $modelKey !== '') {
            $models = (array) config('rule-engine.ui.models', []);
            $meta = $models[$modelKey] ?? null;
            $model = is_string($meta) ? $meta : (is_array($meta) ? ((string)($meta['class'] ?? '')) : '');
        }

        $key = $model && $event ? ($model.'@'.$event) : null;
        $limits = (array) config('rule-engine.trigger_limits', []);
        $limit = $key ? ($limits[$key] ?? null) : null;

        $allowedOperandTypes = is_array($limit) ? ($limit['operand_types'] ?? null) : null;
        $allowedOps = is_array($limit) ? ($limit['operators'] ?? null) : null;
        $allowedActions = is_array($limit) ? ($limit['action_names'] ?? null) : null;

        $operators = $ops->all();
        if (is_array($allowedOps)) {
            $operators = array_intersect_key($operators, array_flip($allowedOps));
        }

        $operandTypes = is_array($allowedOperandTypes) ? $allowedOperandTypes : $operands->supportedTypes();

        $actionNames = $actions->names();
        if (is_array($allowedActions)) {
            $actionNames = array_values(array_filter($actionNames, fn($n) => in_array($n, $allowedActions, true)));
        }

        return response()->json([
            'kind' => 'legacy',
            'key' => $key,
            'model' => $model,
            'event' => $event,
            'operand_types' => array_values($operandTypes),
            'operators' => array_values($operators),
            'actions' => array_map(fn($n) => ['name' => $n, 'label' => $n], $actionNames),
        ]);
    }
}
