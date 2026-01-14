<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAutomationEventRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name' => ['sometimes','required','string','max:190'],
            'description' => ['sometimes','nullable','string'],
            'parameters' => ['sometimes','nullable'],
            'availableActions' => ['sometimes','nullable','array'],
            'enabled' => ['sometimes','boolean'],
        ];
    }
}
