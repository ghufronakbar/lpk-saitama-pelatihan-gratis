<?php

namespace App\Http\Requests\Settings;

use App\Concerns\ProfileValidationRules;
use App\Support\Sanitizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Sanitasi sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => Sanitizer::name($this->string('name')->toString()),
            'email' => Sanitizer::email($this->string('email')->toString()),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->profileRules($this->user()->id);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->profileMessages();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->profileAttributes();
    }
}
