<?php

namespace App\Http\Requests;

use App\Support\Phone;
use App\Rules\UniqueEmail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PatientProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        Phone::normalizeInput($this);
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'address' => ['required', 'string', 'max:500'],
            'phone' => ['required', Phone::RULE, Rule::unique('users', 'phone')->ignore($this->user()?->id)],
            'email' => ['required', 'email:rfc', 'max:255', new UniqueEmail($this->user()?->id)],
        ];
    }

    public function messages(): array
    {
        return ['phone.regex' => 'Enter a valid Indonesian phone number, e.g. 08123456789.'];
    }
}
