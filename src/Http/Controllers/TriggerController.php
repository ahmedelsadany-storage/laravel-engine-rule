<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Storageitsolutions\LaravelRuleEngine\Core\Triggers\TriggerRegistry;
use Storageitsolutions\LaravelRuleEngine\Http\Requests\StoreTriggerRequest;
use Storageitsolutions\LaravelRuleEngine\Http\Requests\UpdateTriggerRequest;
use Storageitsolutions\LaravelRuleEngine\Http\Resources\TriggerResource;
use Storageitsolutions\LaravelRuleEngine\Models\RuleTrigger;

class TriggerController extends Controller
{
    public function index()
    {
        return TriggerResource::collection(
            RuleTrigger::query()->orderBy('key')->paginate(50)
        );
    }

    public function show(RuleTrigger $trigger)
    {
        return new TriggerResource($trigger);
    }

    public function store(StoreTriggerRequest $request, TriggerRegistry $registry)
    {
        $data = $request->validated();

        $key = (string)$data['key'];
        $definition = $this->buildDefinition($data);

        $label = (string)($data['label'] ?? ($definition['label'] ?? $key));

        $trigger = RuleTrigger::query()->create([
            'key' => $key,
            'label' => $label,
            'definition' => $definition,
            'is_active' => (bool)($data['is_active'] ?? true),
        ]);

        $registry->clearCache();

        return (new TriggerResource($trigger))->response()->setStatusCode(201);
    }

    public function update(UpdateTriggerRequest $request, RuleTrigger $trigger, TriggerRegistry $registry)
    {
        $data = $request->validated();

        $definition = array_key_exists('definition', $data)
            ? (array)($data['definition'] ?? [])
            : $this->mergeDefinition($trigger->definition ?? [], $data);

        $label = array_key_exists('label', $data)
            ? (string)($data['label'] ?? $trigger->key)
            : (string)$trigger->label;

        $trigger->update([
            'label' => $label,
            'definition' => $definition,
            'is_active' => array_key_exists('is_active', $data) ? (bool)$data['is_active'] : (bool)$trigger->is_active,
        ]);

        $registry->clearCache();

        return new TriggerResource($trigger->refresh());
    }

    public function destroy(RuleTrigger $trigger, TriggerRegistry $registry)
    {
        $trigger->delete();
        $registry->clearCache();

        return response()->json(['deleted' => true]);
    }

    private function buildDefinition(array $data): array
    {
        if (isset($data['definition']) && is_array($data['definition'])) {
            return $this->normalizeDefinition($data['definition']);
        }

        $def = Arr::only($data, ['model','event','sources','facts','actions','operators','operand_types','limits','handler','label']);
        return $this->normalizeDefinition($def);
    }

    private function mergeDefinition(array $existing, array $data): array
    {
        $incoming = Arr::only($data, ['model','event','sources','facts','actions','operators','operand_types','limits','handler','label']);
        $def = array_merge($existing, $incoming);

        return $this->normalizeDefinition($def);
    }

    private function normalizeDefinition(array $def): array
    {
        // Accept legacy {model,event,...} and normalize to sources
        if (!isset($def['sources']) && isset($def['model'], $def['event'])) {
            $def['sources'] = [
                ['type' => 'eloquent', 'model' => $def['model'], 'event' => $def['event']],
            ];
        }
        return $def;
    }
}
