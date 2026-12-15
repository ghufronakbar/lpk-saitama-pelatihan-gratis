<?php

namespace App\Http\Requests\Admin;

use App\Models\Referral;
use App\Support\ReferralCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Tambah/ubah referral dari dashboard (K-34). Akses admin dijaga middleware role:admin.
 */
class ReferralRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        $this->merge([
            'name' => is_string($name) ? Str::squish($name) : $name,
            'code' => ReferralCode::normalize($this->input('code')),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $referral = $this->route('referral');

        return [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'code' => [
                'required',
                'string',
                'regex:'.ReferralCode::PATTERN,
                Rule::unique(Referral::class)->ignore($referral instanceof Referral ? $referral->id : null),
            ],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama referral wajib diisi.',
            'name.min' => 'Nama referral minimal 3 karakter.',
            'name.max' => 'Nama referral maksimal 100 karakter.',
            'code.required' => 'Kode wajib diisi.',
            'code.regex' => 'Kode hanya boleh huruf dan angka, 3–20 karakter.',
            'code.unique' => 'Kode ini sudah dipakai referral lain.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'code' => 'kode',
            'is_active' => 'status aktif',
        ];
    }

    /**
     * @return array{name: string, code: string, is_active: bool}
     */
    public function values(): array
    {
        /** @var array{name: string, code: string, is_active: bool} */
        return $this->safe()->only(['name', 'code', 'is_active']);
    }
}
