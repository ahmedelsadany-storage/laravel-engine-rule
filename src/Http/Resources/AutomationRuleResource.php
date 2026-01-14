<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class AutomationRuleResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'event' => $this->event,
            'owner_id' => $this->owner_id,
            'conditions' => $this->conditions,
            'conditionOperator' => $this->conditionOperator,
            'actions' => $this->actions,
            'priority' => (float)($this->priority ?? 0),
            'enabled' => (bool)$this->enabled,
            'stop_on_match' => (bool)$this->stop_on_match,
            'createdAt' => optional($this->createdAt)->toISOString(),
            'updatedAt' => optional($this->updatedAt)->toISOString(),
            'deletedAt' => optional($this->deletedAt)->toISOString(),
        ];
    }
}
