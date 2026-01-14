<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TriggerResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key,
            'label' => $this->label,
            'definition' => $this->definition,
            'is_active' => (bool)$this->is_active,
            'created_at' => optional($this->created_at)->toISOString(),
            'updated_at' => optional($this->updated_at)->toISOString(),
        ];
    }
}
