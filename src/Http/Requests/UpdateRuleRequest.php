<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $events = (array) config('rule-engine.events', ['created','updated','deleted']);
        $triggerKeys = array_keys((array) config('rule-engine.triggers', []));

        return [
            'name' => ['sometimes','string','max:255'],

            'trigger_key' => ['sometimes','nullable','string', Rule::in($triggerKeys)],

            'model' => ['sometimes','string','max:255'],
            'event' => ['sometimes', Rule::in($events)],

            'priority' => ['sometimes','integer','min:0','max:100000'],
            'stop_on_match' => ['sometimes','boolean'],
            'is_active' => ['sometimes','boolean'],

            'conditions' => ['sometimes','array'],
            'actions' => ['sometimes','array','min:1'],
        ];
    }
}
