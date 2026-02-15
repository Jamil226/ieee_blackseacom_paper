<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class AuthRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'device_id' => ['required','string','max:128'],
            't1'        => ['required','integer'],
            'sigma'     => ['required','string'], // hex/base64
        ];
    }
}
