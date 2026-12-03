<?php

namespace App\Http\Requests;

use App\Enums\RoleUser;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],

            'role' => [
                'required',
                Rule::enum(RoleUser::class),
            ],

            'bku_id' => [
                Rule::requiredIf(
                    $this->input('role') === RoleUser::OPERATOR_BKU->value
                ),
                'nullable',
                'exists:bku,id',
            ],

            'password' => [
                'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
            'current_password' => [
                'nullable',
                'string',
                Rule::requiredIf(fn() => filled($this->input('password'))),
                function (string $attribute, mixed $value, Closure $fail) use ($user) {
                    if (blank($this->input('password')) || blank($value)) {
                        return;
                    }

                    if(! Hash::check((string) $value, $user->password)){
                        $fail('Password saat ini tidak sesuai dengan akun ini');
                    }
                }
            ]
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 255 karakter.',

            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan.',

            'role.required' => 'Role wajib dipilih.',
            'role.enum' => 'Role yang dipilih tidak valid.',

            'bku_id.required' => 'BKU wajib dipilih untuk Operator BKU.',
            'bku_id.exists' => 'BKU yang dipilih tidak ditemukan.',

            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',

            'current_password.required' => 'Password saat ini wajib diisi untuk mengganti password.',
        ];
    }
}
