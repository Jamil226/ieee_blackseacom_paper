<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class TelemetryRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            't3'     => ['required','integer'],
            'nu'     => ['required','string','max:128'],
            'psi'    => ['required'],        // JSON object or string
            'omega'  => ['required','string'] // HMAC
        ];
    }
}
