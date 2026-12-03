<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SurveyResponseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === 'participant';
    }

    public function rules(): array
    {
        return [
            'answers' => ['present', 'array', 'list', 'max:30'],
            'answers.*' => ['required', 'array:question_id,value'],
            'answers.*.question_id' => ['required', 'integer', 'min:1', 'distinct'],
            'answers.*.value' => ['present'],
        ];
    }
}
