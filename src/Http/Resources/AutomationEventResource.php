<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class AutomationEventResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'event' => $this->event,
            'name' => $this->name,
            'description' => $this->description,
            'parameters' => $this->parameters,
            'availableActions' => $this->availableActions,
            'enabled' => (bool)$this->enabled,
            'createdAt' => optional($this->createdAt)->toISOString(),
            'updatedAt' => optional($this->updatedAt)->toISOString(),
            'deletedAt' => optional($this->deletedAt)->toISOString(),
        ];
    }
}
