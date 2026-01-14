<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class RuleResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'trigger_key' => $this->trigger_key,
            'model' => $this->model,
            'event' => $this->event,
            'priority' => $this->priority,
            'stop_on_match' => $this->stop_on_match,
            'is_active' => $this->is_active,
            'conditions' => $this->conditions,
            'actions' => $this->actions,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
