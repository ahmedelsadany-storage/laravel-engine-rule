<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule as VRule;

class UpdateAutomationRuleRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name' => ['sometimes','required','string','max:190'],
            'description' => ['sometimes','nullable','string'],
            'event' => ['sometimes','string','max:190',
                VRule::exists('automation_events','event')->whereNull('deletedAt')
            ],
            'owner_id' => ['sometimes','string','max:190'],
            'conditions' => ['sometimes','nullable','array'],
            'conditionOperator' => ['sometimes','string', VRule::in(['and','or','AND','OR'])],
            'actions' => ['sometimes','array'],
            'priority' => ['sometimes','numeric'],
            'enabled' => ['sometimes','boolean'],
            'stop_on_match' => ['sometimes','boolean'],
        ];
    }
}
