<?php

namespace App\Http\Requests;

class AdminEventPageRequest extends PageRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    public function rules(): array
    {
        return parent::rules() + [
            'status' => ['nullable', 'string', 'in:draft,published,completed,cancelled'],
        ];
    }
}
