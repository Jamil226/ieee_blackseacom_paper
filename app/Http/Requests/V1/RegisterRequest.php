<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'device_id' => ['required','string','max:128'],
            'eta'       => ['required','string','max:128'],
            't0'        => ['required','integer'],
        ];
    }
}
