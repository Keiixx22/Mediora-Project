<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rules\Password;

class RegisterPatientRequest extends PatientProfileRequest
{
    protected $errorBag = 'register';

    public function rules(): array
    {
        return parent::rules() + [
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }
}
