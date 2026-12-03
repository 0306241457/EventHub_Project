<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SurveyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('event'));
    }

    public function rules(): array
    {
        $presence = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'title' => [$presence, 'required', 'string', 'max:180'],
            'closes_at' => ['sometimes', 'nullable', 'date', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(?::\d{2}(?:\.\d{1,6})?)?(?:Z|[+-]\d{2}:\d{2})$/'],
            'is_published' => ['sometimes', 'boolean'],
            'questions' => [$presence, 'required', 'array', 'list', 'min:1', 'max:30'],
            'questions.*' => ['required', 'array:prompt,type,required'],
            'questions.*.prompt' => ['required', 'string', 'max:500'],
            'questions.*.type' => ['required', 'in:rating,text'],
            'questions.*.required' => ['required', 'boolean'],
        ];
    }
}
