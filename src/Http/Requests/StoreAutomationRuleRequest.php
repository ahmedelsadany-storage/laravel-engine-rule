<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule as VRule;

class StoreAutomationRuleRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name' => ['required','string','max:190'],
            'description' => ['nullable','string'],
            'event' => ['required','string','max:190',
                VRule::exists('automation_events','event')->whereNull('deletedAt')
            ],
            'owner_id' => ['required','string','max:190'],
            'conditions' => ['nullable','array'],
            'conditionOperator' => ['sometimes','string', VRule::in(['and','or','AND','OR'])],
            'actions' => ['required','array'],
            'priority' => ['sometimes','numeric'],
            'enabled' => ['sometimes','boolean'],
            'stop_on_match' => ['sometimes','boolean'],
        ];
    }
}
