<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['admin', 'satpam'], true);
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'date' => ['sometimes', 'date_format:Y-m-d'],
            'item_id' => ['sometimes', 'integer', Rule::exists('items', 'id')],
            'is_late' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'page.integer' => 'Nomor halaman harus berupa angka.',
            'page.min' => 'Nomor halaman minimal 1.',
            'per_page.integer' => 'Jumlah data per halaman harus berupa angka.',
            'per_page.min' => 'Jumlah data per halaman minimal 1.',
            'per_page.max' => 'Jumlah data per halaman maksimal 100.',
            'date.date_format' => 'Tanggal harus menggunakan format YYYY-MM-DD.',
            'item_id.integer' => 'ID santri harus berupa angka.',
            'item_id.exists' => 'Santri tidak ditemukan.',
            'is_late.boolean' => 'Filter keterlambatan harus bernilai benar atau salah.',
        ];
    }
}
