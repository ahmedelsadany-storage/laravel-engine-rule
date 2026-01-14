<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Controllers;

use Illuminate\Routing\Controller;
use Storageitsolutions\LaravelRuleEngine\Core\Triggers\TriggerRegistry;
use Storageitsolutions\LaravelRuleEngine\Http\Requests\StoreAutomationEventRequest;
use Storageitsolutions\LaravelRuleEngine\Http\Requests\UpdateAutomationEventRequest;
use Storageitsolutions\LaravelRuleEngine\Http\Resources\AutomationEventResource;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationEvent;

class AutomationEventController extends Controller
{
    public function index()
    {
        $events = AutomationEvent::query()->orderByDesc('id')->paginate(50);
        return AutomationEventResource::collection($events);
    }

    public function show(AutomationEvent $automationEvent)
    {
        return new AutomationEventResource($automationEvent);
    }

    public function store(StoreAutomationEventRequest $request, TriggerRegistry $triggers)
    {
        $data = $request->validated();
        $event = AutomationEvent::query()->create($data);

        $triggers->clearCache();

        return (new AutomationEventResource($event))->response()->setStatusCode(201);
    }

    public function update(UpdateAutomationEventRequest $request, AutomationEvent $automationEvent, TriggerRegistry $triggers)
    {
        $automationEvent->update($request->validated());
        $triggers->clearCache();

        return new AutomationEventResource($automationEvent->fresh());
    }

    public function destroy(AutomationEvent $automationEvent, TriggerRegistry $triggers)
    {
        $automationEvent->delete();
        $triggers->clearCache();

        return response()->json(['deleted' => true]);
    }
}
