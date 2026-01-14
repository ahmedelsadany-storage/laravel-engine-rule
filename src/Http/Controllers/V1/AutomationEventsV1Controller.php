<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Storageitsolutions\LaravelRuleEngine\Core\Actions\BuiltInActionsMetadata;
use Storageitsolutions\LaravelRuleEngine\Core\Operators\OperatorAliases;
use Storageitsolutions\LaravelRuleEngine\Http\Requests\StoreAutomationEventRequest;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationEvent;

class AutomationEventsV1Controller extends Controller
{
    public function index(Request $request)
    {
        $events = AutomationEvent::query()
            ->whereNull('deletedAt')
            ->where('enabled', true)
            ->orderBy('event')
            ->get()
            ->map(function (AutomationEvent $e) {
                return [
                    'event' => $e->event,
                    'name' => $e->name,
                    'description' => $e->description,
                    'parameters' => $e->parameters ?? [],
                    'availableActions' => $e->availableActions ?? [],
                ];
            })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'events' => $events,
                'actions' => BuiltInActionsMetadata::list(),
                'operators' => OperatorAliases::apiList(),
            ],
        ]);
    }

    public function store(StoreAutomationEventRequest $request)
    {
        $data = $request->validated();

        $event = AutomationEvent::query()->updateOrCreate(
            ['event' => $data['event'], 'user_id' => $data['user_id'], 'deletedAt' => null],
            [
                'name' => $data['name'],
                'description' => $data['description'],
                'parameters' => $data['parameters'],
                'availableActions' => $data['availableActions'],
                'enabled' => $data['enabled'] ?? true,
            ]
        );

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $event->id,
                'event' => $event->event,
                'user_id' => $event->user_id,
                'name' => $event->name,
                'description' => $event->description,
                'parameters' => $event->parameters ?? [],
                'availableActions' => $event->availableActions ?? [],
                'enabled' => $event->enabled,
            ],
            'message' => trans('rule-engine::automation.event_registered'),
        ], 201);
    }
}
