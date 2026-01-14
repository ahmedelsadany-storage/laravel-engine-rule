<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAutomationEventRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'event' => ['required','string','max:190'],
            'user_id' => ['required','integer','exists:users,id'],
            'name' => ['required','array'],
            'description' => ['required','array'],
            'parameters' => ['required','array'],
            'availableActions' => ['required','array'],
            'enabled' => ['sometimes','boolean'],
        ];
    }
}
