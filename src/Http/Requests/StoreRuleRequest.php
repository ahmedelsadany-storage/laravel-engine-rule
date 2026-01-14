<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRuleRequest extends FormRequest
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
            'name' => ['required','string','max:255'],

            'trigger_key' => ['nullable','string', Rule::in($triggerKeys)],

            'model' => ['required_without:trigger_key','string','max:255'],
            'event' => ['required_without:trigger_key', Rule::in($events)],

            'priority' => ['sometimes','integer','min:0','max:100000'],
            'stop_on_match' => ['sometimes','boolean'],
            'is_active' => ['sometimes','boolean'],

            'conditions' => ['required','array'],
            'actions' => ['required','array','min:1'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'priority' => $this->input('priority', 100),
            'stop_on_match' => $this->input('stop_on_match', false),
            'is_active' => $this->input('is_active', true),
        ]);
    }
}
