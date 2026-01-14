<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTriggerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'key' => ['required','string','max:190'],
            'label' => ['nullable','string','max:190'],
            'definition' => ['nullable','array'],
            'is_active' => ['sometimes','boolean'],

            // convenience fields (if definition not provided)
            'model' => ['sometimes','string'],
            'event' => ['sometimes','string'],
            'sources' => ['sometimes','array'],
            'facts' => ['sometimes','array'],
            'actions' => ['sometimes','array'],
            'operators' => ['sometimes','array'],
            'operand_types' => ['sometimes','array'],
            'limits' => ['sometimes','array'],
            'handler' => ['sometimes','string'],
        ];
    }
}
