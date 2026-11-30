<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StoreSumurRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminOrBku() ?? false;
    }

    public function rules(Request $request): array
    {
        return [
            'bku_kontrak_id' => [
                'required',
                'exists:bku_kontrak,id',
                Rule::when(
                    $request->user()->isOperatorBku(),
                    Rule::exists('bku_kontrak', 'id')->where('bku_id', $request->user()->bku_id)
                ),
            ],
            'nama_sumur' => ['required', 'string', 'max:100', 'unique:sumur,nama_sumur'],
            'desa' => ['required', 'string', 'max:100'],
            'kecamatan' => ['required', 'string', 'max:100'],
            'kabupaten' => ['required', 'string', 'max:100'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    public function messages(): array
    {
        return [
            'bku_kontrak_id.required' => 'BKU dan kontrak wajib dipilih.',
            'bku_kontrak_id.exists' => 'BKU dan kontrak yang dipilih tidak valid atau tidak tersedia.',

            'nama_sumur.required' => 'Nama sumur wajib diisi.',
            'nama_sumur.string' => 'Nama sumur harus berupa teks.',
            'nama_sumur.max' => 'Nama sumur maksimal 100 karakter.',
            'nama_sumur.unique' => 'Nama sumur tersebut sudah terdaftar.',

            'desa.required' => 'Desa wajib diisi.',
            'desa.string' => 'Nama desa harus berupa teks.',
            'desa.max' => 'Nama desa maksimal 100 karakter.',

            'kecamatan.required' => 'Kecamatan wajib diisi.',
            'kecamatan.string' => 'Nama kecamatan harus berupa teks.',
            'kecamatan.max' => 'Nama kecamatan maksimal 100 karakter.',

            'kabupaten.required' => 'Kabupaten wajib diisi.',
            'kabupaten.string' => 'Nama kabupaten harus berupa teks.',
            'kabupaten.max' => 'Nama kabupaten maksimal 100 karakter.',

            'latitude.required' => 'Latitude wajib diisi.',
            'latitude.numeric' => 'Latitude harus berupa angka.',
            'latitude.between' => 'Latitude harus berada di antara -90 sampai 90.',

            'longitude.required' => 'Longitude wajib diisi.',
            'longitude.numeric' => 'Longitude harus berupa angka.',
            'longitude.between' => 'Longitude harus berada di antara -180 sampai 180.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'latitude' => str_replace(',', '.', $this->latitude),
            'longitude' => str_replace(',', '.', $this->longitude),
        ]);
    }
}
