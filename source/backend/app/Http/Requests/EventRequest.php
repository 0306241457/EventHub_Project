<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;

class EventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event
            ? $this->user()->can('manage', $event)
            : $this->user()->can('create', Event::class);
    }

    public function rules(): array
    {
        $presence = $this->isMethod('PATCH') ? 'sometimes' : 'required';
        $datetime = [$presence, 'required', 'date', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(?::\d{2}(?:\.\d{1,6})?)?(?:Z|[+-]\d{2}:\d{2})$/'];

        return [
            'title' => [$presence, 'required', 'string', 'max:180'],
            'description' => [$presence, 'required', 'string', 'max:15000'],
            'location' => [$presence, 'required', 'string', 'max:255'],
            'capacity' => [$presence, 'required', 'integer', 'between:1,4294967295'],
            'starts_at' => $datetime,
            'ends_at' => $datetime,
            'registration_deadline' => $datetime,
            'checkin_opens_at' => $datetime,
        ];
    }
}
