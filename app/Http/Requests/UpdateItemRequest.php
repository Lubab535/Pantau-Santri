<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('item')) ?? false;
    }

    /**
     * @return array<string, array<mixed>|string|ValidationRule>
     */
    public function rules(): array
    {
        $item = $this->route('item');

        return [
            'nis' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('items', 'nis')->ignore($item),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'gender' => ['sometimes', 'required', Rule::in(['L', 'P'])],
            'birth_date' => ['sometimes', 'nullable', 'date'],
            'room' => ['sometimes', 'nullable', 'string', 'max:50'],
            'father_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'mother_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'parent_phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'address' => ['sometimes', 'nullable', 'string'],
            'pic_id' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')],
            'status_category_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('type', 'status_keberadaan'),
            ],
            'tunggakan_category_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('type', 'tunggakan'),
            ],
            'performa_category_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('type', 'performa_belajar'),
            ],
            'is_active' => ['sometimes', 'boolean'],
            'qr_code' => ['prohibited'],
            'wali_id' => ['prohibited'],
            'photo' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nis.required' => 'NIS wajib diisi.',
            'nis.string' => 'NIS harus berupa teks.',
            'nis.max' => 'NIS maksimal 20 karakter.',
            'nis.unique' => 'NIS sudah terdaftar.',
            'name.required' => 'Nama santri wajib diisi.',
            'name.string' => 'Nama santri harus berupa teks.',
            'name.max' => 'Nama santri maksimal 100 karakter.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'gender.in' => 'Jenis kelamin harus L atau P.',
            'birth_date.date' => 'Tanggal lahir tidak valid.',
            'room.string' => 'Kamar harus berupa teks.',
            'room.max' => 'Kamar maksimal 50 karakter.',
            'parent_phone.string' => 'Nomor telepon wali harus berupa teks.',
            'parent_phone.max' => 'Nomor telepon wali maksimal 20 karakter.',
            'pic_id.exists' => 'Penanggung jawab tidak ditemukan.',
            'status_category_id.required' => 'Kategori status keberadaan wajib dipilih.',
            'status_category_id.exists' => 'Kategori status keberadaan tidak valid.',
            'tunggakan_category_id.required' => 'Kategori tunggakan wajib dipilih.',
            'tunggakan_category_id.exists' => 'Kategori tunggakan tidak valid.',
            'performa_category_id.exists' => 'Kategori performa belajar tidak valid.',
            'is_active.boolean' => 'Status aktif harus bernilai benar atau salah.',
            'qr_code.prohibited' => 'Kode QR dibuat otomatis dan tidak dapat diubah.',
            'wali_id.prohibited' => 'Wali santri tidak dapat diubah melalui endpoint ini.',
            'photo.prohibited' => 'Foto harus diunggah melalui endpoint foto santri.',
        ];
    }
}
