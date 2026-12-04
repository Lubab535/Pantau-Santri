<?php

namespace App\Http\Requests;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $payment = $this->route('payment');

        return $payment instanceof Payment
            && ($this->user()?->can('update', $payment) ?? false);
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:100'],
            'amount' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'due_date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
            'item_id' => ['prohibited'],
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
            'item_id.prohibited' => 'Santri pada tagihan tidak dapat diubah.',
            'status.prohibited' => 'Status tagihan ditentukan oleh sistem.',
            'paid_at.prohibited' => 'Waktu pembayaran ditentukan oleh sistem.',
            'recorded_by.prohibited' => 'Pencatat pembayaran ditentukan oleh sistem.',
        ];
    }
}
