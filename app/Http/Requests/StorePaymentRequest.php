<?php

namespace App\Http\Requests;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Payment::class) ?? false;
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'item_id' => [
                'required',
                'integer',
                Rule::exists('items', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'title' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['prohibited'],
            'paid_at' => ['prohibited'],
            'recorded_by' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'item_id.required' => 'Santri wajib dipilih.',
            'item_id.integer' => 'ID santri harus berupa angka.',
            'item_id.exists' => 'Santri tidak ditemukan atau tidak aktif.',
            'title.required' => 'Judul tagihan wajib diisi.',
            'title.string' => 'Judul tagihan harus berupa teks.',
            'title.max' => 'Judul tagihan maksimal 100 karakter.',
            'amount.required' => 'Jumlah tagihan wajib diisi.',
            'amount.numeric' => 'Jumlah tagihan harus berupa angka.',
            'amount.gt' => 'Jumlah tagihan harus lebih dari nol.',
            'amount.max' => 'Jumlah tagihan melebihi batas maksimum.',
            'due_date.required' => 'Tanggal jatuh tempo wajib diisi.',
            'due_date.date_format' => 'Tanggal jatuh tempo harus menggunakan format YYYY-MM-DD.',
            'note.string' => 'Catatan harus berupa teks.',
            'note.max' => 'Catatan maksimal 255 karakter.',
            'status.prohibited' => 'Status tagihan ditentukan oleh sistem.',
            'paid_at.prohibited' => 'Waktu pembayaran ditentukan oleh sistem.',
            'recorded_by.prohibited' => 'Pencatat pembayaran ditentukan oleh sistem.',
        ];
    }
}
