<?php

namespace App\Http\Requests;

use App\Models\Item;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Item::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'string', 'max:100'],
            'status_category_id' => [
                'sometimes',
                'integer',
                Rule::exists('categories', 'id')->where('type', 'status_keberadaan'),
            ],
            'tunggakan_category_id' => [
                'sometimes',
                'integer',
                Rule::exists('categories', 'id')->where('type', 'tunggakan'),
            ],
            'performa_category_id' => [
                'sometimes',
                'integer',
                Rule::exists('categories', 'id')->where('type', 'performa_belajar'),
            ],
            'room' => ['sometimes', 'string', 'max:50'],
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
            'search.string' => 'Pencarian harus berupa teks.',
            'search.max' => 'Pencarian maksimal 100 karakter.',
            'status_category_id.integer' => 'Kategori status keberadaan harus berupa angka.',
            'status_category_id.exists' => 'Kategori status keberadaan tidak valid.',
            'tunggakan_category_id.integer' => 'Kategori tunggakan harus berupa angka.',
            'tunggakan_category_id.exists' => 'Kategori tunggakan tidak valid.',
            'performa_category_id.integer' => 'Kategori performa belajar harus berupa angka.',
            'performa_category_id.exists' => 'Kategori performa belajar tidak valid.',
            'room.string' => 'Kamar harus berupa teks.',
            'room.max' => 'Kamar maksimal 50 karakter.',
        ];
    }
}
