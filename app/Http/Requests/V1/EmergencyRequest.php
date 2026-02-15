<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class EmergencyRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'in:COLLISION,BRAKE,ICING,OBSTACLE'],
            'lat'  => ['required', 'numeric'],
            'lon'  => ['required', 'numeric'],
            'ts'   => ['required', 'integer'], // timestamp of event
        ];
    }
}
